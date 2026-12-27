# Auditing and Alerting

This app records a lot of things that happen, and a few things that need a human to look at. The records come from three places: staff and player actions in the web app, events sent by the Minecraft servers, and automated checks on what players write in-game. This doc explains how those pieces fit together, so you know where to look when you add a new audit or alert.

For how server requests are deduplicated before any of this runs, read [server event idempotency](server-event-idempotency.md). For how the servers authenticate, read [server tokens](server-tokens.md). This doc assumes both.

## The Four Pieces

| Piece | What it answers | Main code |
|---|---|---|
| Model auditing | "Who changed this row, and what was it before?" | [Auditable](../../../app/Models/Server.php), [AuditEventRecorder](../../../app/Core/Domains/Auditing/AuditEventRecorder.php) |
| Server endpoint auditing | "What did the game server tell us happened?" | [routes/api.php](../../../routes/api.php) |
| Content scanners | "Is this sign, book, or item text something we should flag?" | [ItemContentModerationService](../../../app/Domains/MinecraftItemContentModeration/Services/ItemContentModerationService.php) |
| Security alerts | "Does a human need to look at this now?" | [SecurityAlertService](../../../app/Domains/SecurityAlerts/Services/SecurityAlertService.php) |

Model auditing and server endpoint auditing are about recording history. Content scanning and security alerts are about detection and follow-up. The two halves meet at the security alert, which is the one thing that gets sent to a human.

## How the Pieces Connect

Most of the flow starts with a request from a game server:

```mermaid
flowchart LR
    S[Game server] -->|Bearer token| MW[RequireServerToken]
    MW --> IDEM[ServerEventIdempotency]
    IDEM --> AUD[Command / OP audit rows]
    IDEM --> OUT[Item content outbox]
    IDEM --> SA[Security alert endpoint]
    OUT -->|dispatcher| SCAN[ScanItemContentAuditJob]
    SCAN -->|flagged| ALERT[SecurityAlertService]
    SA --> ALERT
    ALERT -->|HIGH or CRITICAL, new only| DISCORD[Discord webhook]
```

Three rules hold across all of it:

- Server requests are idempotent. Each event carries an ID, and retries do not create duplicate rows. The mechanism lives in [ServerEventIdempotency](../../../app/Domains/MinecraftServerEvents/Services/ServerEventIdempotency.php), covered in the idempotency doc.
- Web app changes go through the model observers or an explicit `AuditEventRecorder` call. Nothing is audited by accident.
- Only `SecurityAlertService` creates alerts. Scanners and the security alert endpoint both use it, so grouping and Discord routing work the same way for everything.

## Model Auditing

Model auditing uses [owen-it/laravel-auditing](https://github.com/owen-it/laravel-auditing). It is opt-in per model. A model needs the `AuditableContract` interface, the `Auditable` trait, and an explicit `$auditInclude` list. Without the list, nothing is recorded. See [Server.php](../../../app/Models/Server.php) and [MinecraftBuild.php](../../../app/Models/MinecraftBuild.php) for examples.

Global behavior lives in [config/audit.php](../../../config/audit.php). Auditing can be turned off with `AUDITING_ENABLED`. Records go to the `audits` table without queueing.

### Domain events that are not model changes

Some actions don't change a single model in a way the observer can capture. Account activation, Discord linking, ban appeal decisions, and build rank approvals are examples. These call [AuditEventRecorder](../../../app/Core/Domains/Auditing/AuditEventRecorder.php) directly:

```php
app(AuditEventRecorder::class)->record(...);
```

The recorder does nothing if auditing is disabled. It also does nothing in console context unless `audit.console` is on, which is off by default (see below).

### System actions and the causer

Background jobs such as Stripe webhooks, donor perk expiry, and unactivated account cleanup have no logged-in user. They still need to show up as a cause in the audit trail. A [SystemCauser](../../../app/Core/Domains/Auditing/Causers/SystemCauser.php) value identifies the job, and [SystemCauseResolver::runAs()](../../../app/Core/Domains/Auditing/Causers/SystemCauseResolver.php) wraps the work.

`runAs()` does three things for the duration of the callback:

1. Sets the causer.
2. Forces `audit.console` on, so console-run jobs are audited too.
3. Restores both values in a `finally` block.

The causer name is written to the audit `tags` column. [ExpireDonorPerks](../../../app/Domains/Donations/UseCases/ExpireDonorPerks.php) is a good reference. Don't turn on `audit.console` globally. It would audit every artisan command, including noisy scheduled ones.

Sensitive attributes are masked as `[REDACTED]` by [MaskedValueRedactor](../../../app/Core/Domains/Auditing/Redactors/MaskedValueRedactor.php). Keep secrets out of `$auditInclude` lists in the first place.

Staff can browse the trail under `/audit` (see [routes/web/admin.php](../../../routes/web/admin.php)). Access is gated by the `access-audit` permission.

## Server Endpoint Auditing

The game servers send events to `/api/v3/server/...`. All of these routes sit behind `RequireServerToken`, which checks the Bearer token and the optional per-token IP allow-list. A bad token returns 401. A disallowed IP returns 403. The middleware sets the server ID that the rest of the request uses. The body never supplies it.

| Endpoint | Purpose | Idempotent? |
|---|---|---|
| `audit/command-executions` | Batches of commands run on the server | Yes, per event `id` |
| `audit/item-content` | Sign, book, and item text for scanning | Yes, reserved receipt |
| `audit/command/op` | `/op` usage | No receipt; see gotchas |
| `alerts` | Alerts raised by the server's own checks | Yes, reserved receipt |

### Command executions

Commands come in batches of up to 500 events. Each event is processed by `CommandExecutionIngestionService` inside one transaction, and each one goes through `ServerEventIdempotency::execute()`.

If an event includes an `elevation_id`, the service checks that the elevation belongs to the player UUID in the event. If it doesn't, that event is rejected with a 422 and an error at its index. The response is 200 when everything is accepted and 422 when anything is rejected.

Commands are deleted after one year, including those from an OP elevation. The elevation itself is kept. `CommandExecution` is a prunable model, so the scheduled `model:prune` command does this.

### OP audits and elevation

Operator (OP) access is handled as a time-limited elevation, not a permanent grant. [OpElevationService](../../../app/Domains/MinecraftPim/Services/OpElevationService.php) creates a `PlayerOpElevation` that lasts three hours. A player can have only one active elevation at a time, and a second request raises `AlreadyElevatedException`. Grants and revocations send Discord messages.

When a server reports `/op`, [OpAuditService](../../../app/Domains/MinecraftPim/Services/OpAuditService.php) stores a `CommandAudit` row and posts to the channel configured by `DISCORD_WEBHOOK_OP_ELEVATION`. If that config key is missing, it throws.

## Item Content Scanning

Players can write text into signs, books, and item names. The game server sends that text to the web app, which scans it asynchronously. This is the most involved part of the system, so it's worth reading in order.

### Ingestion

[MinecraftItemContentAuditController](../../../app/Http/Controllers/Api/v3/Server/MinecraftItemContentAuditController.php) validates the payload and enforces the size limits in [config/item_content_moderation.php](../../../config/item_content_moderation.php) (96 KB per request, 32 KB of content). It then:

1. Hashes the content and stores it in `minecraft_item_content_versions`. Identical text from the same server is stored once, with an `occurrence_count`.
2. In one transaction, creates an `ItemContentAudit` row and a matching outbox row with status `pending`.
3. Returns `202 {"status":"accepted"}`.

The endpoint does not scan anything inline. Scanning happens later, so a slow or unavailable scanner never slows down the game server.

### The outbox

The outbox row is what makes the scan reliable. [ItemContentModerationOutboxDispatcher](../../../app/Domains/MinecraftItemContentModeration/Services/ItemContentModerationOutboxDispatcher.php) moves rows through these states:

`pending → dispatching → dispatched → processing → completed`, or `failed`.

The scheduled `item-content-audits:dispatch` command (every minute) claims due rows with an `attempt_token` and queues `ScanItemContentAuditJob`. The job only runs if the token still matches, so a stale copy of a row can't do the work twice.

Recovery works on rows that got stuck without moving forward:

- A row stuck in `dispatching` means the claim expired before the job was queued. It gets reset.
- A row stuck in `processing` means the worker died mid-scan. It gets reset.

Both use `stuck_after_minutes` (15 by default). A row that is already queued and waiting is left alone. Waiting in the queue is not a failure.

Failures retry with exponential backoff starting at 5 seconds and capped at 900 seconds. After `max_attempts` (10 by default), the row is marked `failed`.

### The scan itself

[ScanItemContentAuditJob](../../../app/Domains/MinecraftItemContentModeration/Jobs/ScanItemContentAuditJob.php) runs with `tries=1`. Retries are owned by the outbox, not by Laravel's queue. Don't add queue-level retries on this job, or you'll get two retry systems fighting each other.

If the version was already scanned and is `clean` or `flagged`, the job reuses the stored result. Otherwise it calls `ItemContentModerationService::scan()`. The result is written back to the version, along with a retention expiry date. If the content is flagged, the job calls `SecurityAlertService::createOrGroup()`.

### Scanners

[ItemContentModerationService](../../../app/Domains/MinecraftItemContentModeration/Services/ItemContentModerationService.php) always runs the Blasp word filter:

- [Blasp](../../../app/Domains/MinecraftItemContentModeration/Services/BlaspItemContentModerationProvider.php) uses English rules. Its levels map to severity as follows: Moderate becomes LOW, High becomes MEDIUM, and Extreme becomes HIGH. Mild is not alerted.

The OpenAI moderation model is optional and turns on with `ITEM_CONTENT_OPENAI_ENABLED`.

- [OpenAiItemContentModerationProvider](../../../app/Domains/MinecraftItemContentModeration/Services/OpenAiItemContentModerationProvider.php) uses `omni-moderation-latest` with a 10-second timeout by default. Each category it flags is mapped to a severity through `item_content_moderation.openai.categories`.

Missing `OPENAI_API_KEY` throws when OpenAI is enabled. The job will then fail and the outbox will retry it, so a misconfigured key shows up as a growing backlog, not as silent passes.

### Retention

Scanned content is kept for a limited time. Clean content is kept 60 days by default, and flagged content 360 days. [PruneExpiredItemContentData](../../../app/Domains/MinecraftItemContentModeration/Jobs/PruneExpiredItemContentData.php) runs daily and clears the stored text for expired versions. It skips any version that still has an unresolved HIGH or CRITICAL alert, so an open investigation keeps its evidence.

### Monitoring

[ItemContentModerationMonitor](../../../app/Domains/MinecraftItemContentModeration/Services/ItemContentModerationMonitor.php) runs every five minutes and checks the backlog and failure counts. When either is above a threshold, it writes a `Log::warning`. This is the only alerting on the content path. It does not post to Discord. Adding a Discord message would be a behavior change, so do that deliberately.

## Security Alerts

Security alerts are the shared output of everything above. A row in `security_alerts` represents something worth a human's attention. It has a severity (`low`, `medium`, `high`, `critical`) and a status (`open`, `investigating`, `closed`).

### Creating and grouping

[SecurityAlertService::createOrGroup()](../../../app/Domains/SecurityAlerts/Services/SecurityAlertService.php) does the work:

- It is idempotent on `event_id`, so a retried request won't create a second alert.
- If an OPEN or INVESTIGATING alert already has the same `active_deduplication_key`, the new event increments `occurrence_count` and updates the first and last seen times. Repeated flags on the same content therefore collapse into one alert.
- Otherwise it creates a new alert.

The deduplication key is set by the caller. For content flags it is built from the content hash and the category fingerprint. That choice controls how noisy the alert queue gets, so think about it before adding a new detector.

Concurrent inserts can hit a unique constraint. The service retries those cases.

### Discord routing

A Discord message is sent only when all of these are true:

- The alert is newly created, not grouped into an existing one.
- Its severity is HIGH or CRITICAL.

The destination is `DISCORD_WEBHOOK_SECURITY_ALERT`, read through `SecurityAlert::routeNotificationForDiscord()`. If the webhook is missing, a warning is logged. `SecurityAlertCreatedNotification` is queued on the CRITICAL queue, retries up to five times with backoff, and is sent after the transaction commits. It can mention a staff role set by `DISCORD_SECURITY_ALERT_STAFF_ROLE_ID`.

Grouped occurrences and lower severities do not notify. Resolution has its own `SecurityAlertResolvedNotification`.

### Triage

Staff work alerts in the admin area under `/review/security-alerts` (see [routes/web/admin.php](../../../routes/web/admin.php)). The use cases are:

- mark investigating
- close, with a reason
- reopen
- assign or unassign
- add a note

Each one goes through `SecurityAlertActivityRecorder`, which writes a `SecurityAlertActivity` row. That gives you the history of who did what to an alert.

### Recovery

If a server-submitted alert was reserved but never processed, the `server-events:recover-security-alerts` command (every minute) re-dispatches it. See the idempotency doc for how reserved receipts work.

## Gotchas

- **The op audit endpoint is not idempotent.** `audit/command/op` writes a row and sends a Discord message on every call. Retries can duplicate both. Changing that requires a receipt, which is a behavior change.
- **Two retry systems exist on the content path.** The outbox retries. `ScanItemContentAuditJob` has `tries=1`. Keep it that way.
- **Config defaults and code fallbacks differ.** The retention code falls back to 14 and 180 days if a key is missing. [config/item_content_moderation.php](../../../config/item_content_moderation.php) sets 60 and 360. Set the config key explicitly in any environment where it matters.
- **Console audits are off by default.** Only `SystemCauseResolver::runAs()` turns them on, and only while it runs.
- **Monitoring logs, it doesn't page.** A growing outbox backlog is visible in logs, not in Discord, unless someone checks.
- **Don't store secrets in audited attributes.** Masking exists, but the cleanest fix is to leave the attribute out of `$auditInclude`.
