# Account Deletion

Members can delete their account from their account settings, and staff can delete one from the admin panel. We never remove the `accounts` row, because payments, applications, appeals and other records point to it. Instead we lock the account, and later scrub it: every personal detail is replaced or removed, and records show "Deleted account" in its place.

__Deletion is not instant.__ By default there's a 14 day grace period in which staff can cancel it.

## Why it works this way

People have a right to have their data removed, but someone who broke the rules shouldn't be able to erase the evidence by deleting their account. Therefore we keep an access-restricted, encrypted copy for a limited time (or longer for risky accounts) for an archival period.

Once the archival period has passed, the remaining data is hashed and removed. This allows us to check that a problematic player hasn't re-registered an account later, and without retaining their personally identifiable information.

## The stages

```mermaid
stateDiagram-v2
    [*] --> Pending: Deletion requested
    Pending --> [*]: Cancelled by staff
    Pending --> Scrubbed: Grace period ends (14 days)
    Scrubbed --> HashOnly: Archive expires
    HashOnly --> [*]: Email hash expires
```

| Stage | Low risk | High risk |
|---|---|---|
| Grace period | 14 days | 14 days |
| Encrypted archive, after the scrub | 3 weeks | 3 months |
| Email hash, counted from the scrub | 12 months | 2 years |

Each deletion is one row in the `account_deletions` table (`AccountDeletion` model), which lives from the request until the hash expires.

### Requested

`RequestAccountDeletion` does the following straight away:

- Saves an encrypted copy of the person's details (the archive).
- Replaces the username and email address with "Deleted account", and sets `accounts.deleted_at`.
- Unlinks their Minecraft players.
- Signs them out everywhere and removes their tokens, password resets and pending codes.
- Emails them the scrub date, so someone whose account was hijacked finds out.

So `Account::isDeleted()` is true from the request onwards, not only after the scrub. To tell the two apart, check `scrubbed_at` on the deletion record.

While an account is pending, its email address can't be used by another account, so that it can be given back.

### Cancelled

Staff can cancel until the grace period ends (`CancelAccountDeletion`). The email, username and players are restored from the archive. A player that has since joined another account stays there, and a username that has been taken gets a number added. Cancelled subscriptions and signed out sessions don't come back.

### Scrubbed

`ScrubAccount` removes what's left: Discord and other connections, roles, badges, friendships, the Stripe customer, the text of staff applications, the contact details on appeals and reports, and personal values in the audit history. Pending applications are closed. __This can't be undone.__

Afterwards the old address is emailed to say it's done. For an immediate deletion this is the only email, as there's no scrub date to send.

### Expired

When the archive expires, it's erased along with the link to the account. What remains is the email hash and why the account was scored as it was. When the hash expires, the row is deleted.

## Billing

A member can't request deletion while Stripe could still charge them. `AccountBilling` asks Stripe directly and blocks on:

- A subscription that hasn't been cancelled. One already set to end at the period end is fine.
- An unpaid invoice.
- A payment that is still processing.

If Stripe can't be reached, the request is refused and nothing changes.

Staff aren't blocked. Their deletion cancels the subscriptions itself, without a refund, because a locked account has no way to cancel.

The scrub deletes the Stripe customer, which ends a cancelled subscription even if its paid period hasn't finished. The delete page and the admin panel warn about this.

## Risk score

`AccountDeletionRiskScorer` adds up points. __50 or more is high risk.__

| On record | Points |
|---|---|
| Active ban, or banned in the last 12 months | 50 |
| Disputed payment | 50 |
| Open security alert | 50 |
| Only older bans | 30 |
| Open player report against them | 30 |
| Each warning in the last 12 months | 15 |

- Bans overturned on appeal and refunds don't count.
- Players unlinked before the request still count. They're found through the audit history.
- The account is scored at the request and again at the scrub, and the higher score wins.

To change a score, edit the scorer. To change the threshold or how long things are kept, edit the `DeletionRiskLevel` enum, then update the wording on the member's delete page and in the privacy policy.

## Alerts

A [security alert](auditing-and-alerting.md) is raised only when a __high risk member requests deletion themselves__. It isn't raised when staff delete an account, or when the score only goes up during the grace period.

The alert holds the account ID, player name, score and reasons. It deliberately has no email or IP address, because alerts are kept longer than the archive and are also posted to Discord. If a member's deletion is cancelled and they ask again while the alert is still open, it's counted on the same alert.

## In the admin panel

Staff with the `web.manage.accounts.delete` permission see a __Deletion__ tab on the account page. It has the delete button and shows the score, the reasons for it and what will happen. When deleting, they can tick __Scrub immediately__ to skip the grace period. The archive is still kept. They can't delete their own account here, and only administrators can delete an administrator.

Reading an archive needs a separate permission, `web.manage.accounts.view_deletion_archive`, and each view is recorded in the audit log.

If a verified email address matches the hash of a deleted account, the card says so. It doesn't block anything.

## Running it

The `account-deletions:process` command runs hourly. It scrubs accounts that are due, erases expired archives and deletes expired rows. It's [scheduled](queues-and-scheduled-tasks.md#scheduling-a-task) in `AccountDeletionServiceProvider`.

If a scrub fails, for example because Stripe is down, the account stays locked and the next run tries again.

| Setting | Purpose |
|---|---|
| `ACCOUNT_DELETION_HASH_KEY` | Secret for the email hashes. `APP_KEY` is used if it's empty |

Changing the hash key stops old hashes from matching. The archive is encrypted with `APP_KEY`, so when rotating that, keep the old value in `APP_PREVIOUS_KEYS` until existing archives have expired.

## What isn't removed

Be accurate about this if someone asks what we still hold:

- Bans and warnings stay on the Minecraft players, and so does the player's own game data.
- The audit history still shows which players were linked to the account ID
- Free text written by people, such as appeal explanations and report details, may mention names and other PII. We cannot reliably scrub this.
- Payment records stay, and Stripe keeps its own records. This data is already minimal, so this is not considered PII.
- Server logs and backups expire on their own schedules.

## When you add new data

If you store something personal against an account, add it to `ScrubAccount`. Add it to the archive in `RequestAccountDeletion` too, if staff would need it while looking into someone. If it's a new way to sign in or change an account, make sure a deleted account can't use it.

Code that lists or picks accounts should usually leave out those with `deleted_at` set.
