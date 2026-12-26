<?php

use App\Domains\MinecraftItemContentModeration\Data\ItemContentScanStatus;
use App\Domains\MinecraftItemContentModeration\Jobs\ScanItemContentAuditJob;
use App\Domains\MinecraftItemContentModeration\Services\ItemContentModerationOutboxDispatcher;
use App\Domains\MinecraftItemContentModeration\Services\ItemContentModerationService;
use App\Domains\SecurityAlerts\Data\SecurityAlertSeverity;
use App\Domains\SecurityAlerts\Notifications\SecurityAlertCreatedNotification;
use App\Domains\SecurityAlerts\Services\SecurityAlertService;
use App\Models\ItemContentAudit;
use App\Models\ItemContentVersion;
use App\Models\SecurityAlert;
use App\Models\ServerToken;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\Support\ItemContentModeration;

/**
 * Dispatches the pending outbox entries and runs every pushed scan job.
 */
function scanPendingItemContentAudits(): void
{
    app(ItemContentModerationOutboxDispatcher::class)->dispatchDue();

    foreach (Queue::pushed(ScanItemContentAuditJob::class) as $job) {
        $job->handle(app(ItemContentModerationService::class), app(SecurityAlertService::class));
    }
}

function assertNoItemContentAuditStored(): void
{
    test()->assertDatabaseCount('minecraft_item_content_audits', 0);
    test()->assertDatabaseCount('minecraft_item_content_versions', 0);
    test()->assertDatabaseCount('minecraft_item_content_moderation_outbox', 0);
    test()->assertDatabaseCount('event_receipts', 0);
}

describe('authentication and validation', function () {
    it('requires a server token', function () {
        $this->postJson(ItemContentModeration::ENDPOINT, ItemContentModeration::payload())
            ->assertUnauthorized();

        assertNoItemContentAuditStored();
    });

    it('rejects an invalid request without storing anything', function (Closure $makePayload, string $field, string $message) {
        $this->withServerToken()
            ->postJson(ItemContentModeration::ENDPOINT, $makePayload(ItemContentModeration::payload()))
            ->assertUnprocessable()
            ->assertInvalid([$field => $message]);

        assertNoItemContentAuditStored();
    })->with([
        'invalid event ID' => [fn (array $p) => [...$p, 'event_id' => 'not-a-uuid'], 'event_id', 'must be a valid UUID'],
        'non-UTC timestamp' => [fn (array $p) => [...$p, 'occurred_at' => '2026-12-01T00:00:00-05:00'], 'occurred_at', 'format is invalid'],
        'timestamp with ten fractional digits' => [fn (array $p) => [...$p, 'occurred_at' => '2026-12-01T00:00:00.1234567890Z'], 'occurred_at', 'format is invalid'],
        'unsupported top-level field' => [fn (array $p) => [...$p, 'server_id' => 1], 'payload', 'contains unsupported fields'],
        'request over the size limit' => [fn (array $p) => [...$p, 'unexpected' => str_repeat('x', 97 * 1024)], 'payload', 'exceeds the maximum size'],
        'body nested too deeply' => [fn (array $p) => [...$p, 'metadata' => ['page_count' => 1, 'title' => array_reduce(range(1, 16), fn ($carry) => [$carry], 'x')]], 'payload', 'must be valid JSON'],
        'unsupported player field' => [fn (array $p) => [...$p, 'player' => [...$p['player'], 'role' => 'operator']], 'player', 'contains unsupported fields'],
        'player without a name' => [fn (array $p) => [...$p, 'player' => ['uuid' => $p['player']['uuid']]], 'player.name', 'field is required'],
        'invalid player UUID' => [fn (array $p) => [...$p, 'player' => ['uuid' => 'invalid', 'name' => 'ExamplePlayer']], 'player.uuid', 'valid Minecraft UUID'],
        'unknown content type' => [fn (array $p) => [...$p, 'content_type' => 'map'], 'content_type', 'is invalid'],
        'mail content type' => [fn (array $p) => [...$p, 'content_type' => 'mail', 'text_fields' => ['mail.body' => 'Hello']], 'content_type', 'is invalid'],
        'missing content' => [fn (array $p) => array_diff_key($p, ['content' => true]), 'content', 'must be a string'],
        'non-string content' => [fn (array $p) => [...$p, 'content' => 123], 'content', 'must be a string'],
        'content over the byte limit' => [fn (array $p) => [...$p, 'content' => str_repeat('x', 32769)], 'content', 'exceeds the maximum size'],
        'metadata as a list' => [fn (array $p) => [...$p, 'metadata' => ['page_count']], 'metadata', 'must be a JSON object'],
        'unsupported metadata field' => [fn (array $p) => [...$p, 'metadata' => ['page_count' => 1, 'unexpected' => 'value']], 'metadata', 'contains unsupported fields'],
        'book page count as a string' => [fn (array $p) => [...$p, 'metadata' => ['page_count' => '1']], 'metadata.page_count', 'integer from 0 to 100'],
        'book page count over 100' => [fn (array $p) => [...$p, 'metadata' => ['page_count' => 101]], 'metadata.page_count', 'integer from 0 to 100'],
        'book title over 64 characters' => [fn (array $p) => [...$p, 'metadata' => ['page_count' => 1, 'title' => str_repeat('t', 65)]], 'metadata.title', 'at most 64 characters'],
        'sign without coordinates' => [fn (array $p) => [...$p, 'content_type' => 'sign', 'metadata' => ['world_uuid' => '123e4567-e89b-12d3-a456-426614174000']], 'metadata', 'missing required fields'],
        'sign with an invalid world' => [fn (array $p) => [...$p, 'content_type' => 'sign', 'metadata' => ['world_uuid' => 'world', 'x' => 1, 'y' => 2, 'z' => 3]], 'metadata.world_uuid', 'must be a valid UUID'],
        'sign with a string coordinate' => [fn (array $p) => [...$p, 'content_type' => 'sign', 'metadata' => ['x' => '1', 'y' => 2, 'z' => 3]], 'metadata.x', 'finite JSON numbers'],
        'item rename with an invalid material' => [fn (array $p) => [...$p, 'content_type' => 'item_rename', 'metadata' => ['item_type' => 'diamond sword', 'quantity' => 1]], 'metadata.item_type', 'valid material name'],
        'item rename with no quantity' => [fn (array $p) => [...$p, 'content_type' => 'item_rename', 'metadata' => ['item_type' => 'DIAMOND_SWORD', 'quantity' => 0]], 'metadata.quantity', 'integer from 1 to 127'],
        'text fields as a list' => [fn (array $p) => [...$p, 'text_fields' => ['Original item text']], 'text_fields', 'must be a JSON object'],
        'text field path for another item type' => [fn (array $p) => [...$p, 'text_fields' => ['sign.lines[0]' => 'text']], 'text_fields.sign.lines[0]', 'not valid for this item type'],
        'non-string text field' => [fn (array $p) => [...$p, 'text_fields' => ['book.pages[0]' => 1]], 'text_fields.book.pages[0]', 'must be a string'],
        'book title text field over 64 characters' => [fn (array $p) => [...$p, 'text_fields' => ['book.title' => str_repeat('t', 65)]], 'text_fields.book.title', 'at most 64 characters'],
        'one text field over the size limit' => [fn (array $p) => [...$p, 'text_fields' => ['book.pages[0]' => str_repeat('x', 32769)]], 'text_fields.book.pages[0]', 'exceeds the maximum size'],
        'text fields over the combined size limit' => [fn (array $p) => [...$p, 'text_fields' => ['book.pages[0]' => str_repeat('x', 20000), 'book.pages[1]' => str_repeat('x', 20000)]], 'text_fields', 'exceed the maximum combined size'],
        'too many text fields' => [fn (array $p) => [...$p, 'text_fields' => array_fill_keys(array_map(fn (int $i): string => "book.pages[{$i}]", range(0, 102)), 'x')], 'text_fields', 'too many fields'],
    ]);

    it('rejects query parameters so content cannot be smuggled outside the body', function () {
        $this->withServerToken()
            ->postJson(ItemContentModeration::ENDPOINT.'?content=raw-content-sentinel', ItemContentModeration::payload())
            ->assertUnprocessable()
            ->assertInvalid(['payload' => 'does not accept query parameters']);

        assertNoItemContentAuditStored();
    });
});

describe('ingestion', function () {
    it('stores the audit, a pending content version, an outbox entry and a content-free receipt', function (
        array $overrides,
        string $fieldsJson,
    ) {
        $this->travelTo('2026-12-08 14:00:00');
        Queue::fake([ScanItemContentAuditJob::class]);
        $serverToken = ServerToken::factory()->create();
        $payload = ItemContentModeration::payload($overrides);

        $this->withServerToken($serverToken)
            ->postJson(ItemContentModeration::ENDPOINT, $payload)
            ->assertAccepted()
            ->assertExactJson(['status' => 'accepted']);

        $audit = ItemContentAudit::query()->sole();
        expect($audit)
            ->server_id->toBe($serverToken->server_id)
            ->event_id->toBe($payload['event_id'])
            ->player_uuid->toBe('123e4567-e89b-12d3-a456-426614174000')
            ->player_name->toBe('ExamplePlayer')
            ->object_type->toBe($payload['content_type'])
            ->metadata->toBe($payload['metadata'])
            ->moderation_status->toBe(ItemContentScanStatus::PENDING);
        expect($audit->occurred_at->format('Y-m-d\TH:i:s.u\Z'))->toBe('2026-12-01T00:00:00.123456Z');
        expect($audit->contentVersion)
            ->server_id->toBe($serverToken->server_id)
            ->content->toBe($payload['content'])
            ->content_fields->toBe(json_decode($fieldsJson, true))
            ->content_hash->toBe(hash('sha256', $fieldsJson))
            ->occurrence_count->toBe(1)
            ->scan_status->toBe(ItemContentScanStatus::PENDING)
            ->content_expires_at->toBeNull();
        expect(ItemContentModeration::outbox($audit->id))
            ->status->toBe('pending')
            ->attempt_count->toBe(0)
            ->next_attempt_at->toBe('2026-12-08 14:00:00.000000')
            ->dispatched_at->toBeNull();
        $this->assertDatabaseHas('event_receipts', [
            'server_id' => $serverToken->server_id,
            'event_type' => 'minecraft.item_content_audit',
            'event_id' => $payload['event_id'],
            'processing_payload' => null,
            'response_body' => '{"status":"accepted"}',
            'response_status' => 202,
        ]);
        Queue::assertNothingPushed();
    })->with([
        'book with title and author' => [
            ['content' => "  Café ✨\nsecond page  "],
            '{"book.author":"ExamplePlayer","book.pages[0]":"  Café ✨","book.pages[1]":"second page  ","book.title":"Field notes"}',
        ],
        'cleared sign' => [
            ['content_type' => 'sign', 'content' => '', 'metadata' => ['world_uuid' => '123e4567-e89b-12d3-a456-426614174000', 'x' => 10, 'y' => 64, 'z' => -5]],
            '{"sign.lines[0]":""}',
        ],
        'item rename' => [
            ['content_type' => 'item_rename', 'content' => 'New display name', 'metadata' => ['item_type' => 'DIAMOND_SWORD', 'quantity' => 1]],
            '{"item.custom_name":"New display name"}',
        ],
        'explicit text fields' => [
            ['content' => 'A calm page', 'text_fields' => ['book.title' => 'Notes', 'book.pages[0]' => 'A calm page']],
            '{"book.pages[0]":"A calm page","book.title":"Notes"}',
        ],
    ]);

    it('accepts a large book within the configured request and content limits', function () {
        Queue::fake([ScanItemContentAuditJob::class]);
        $content = str_repeat(str_repeat('a', 250)."\n", 100);

        $this->withServerToken()
            ->postJson(ItemContentModeration::ENDPOINT, ItemContentModeration::payload([
                'content' => $content,
                'metadata' => ['page_count' => 100, 'title' => 'Long book', 'author' => 'ExamplePlayer'],
            ]))
            ->assertAccepted();

        expect(ItemContentAudit::query()->sole()->contentVersion->content)->toBe($content);
    });

    it('accepts the shared item-content request contract fixture', function () {
        Queue::fake([ScanItemContentAuditJob::class]);
        $fixture = json_decode(
            file_get_contents(base_path('tests/Fixtures/item-content-audit-payload-contract.json')),
            true,
            16,
            JSON_THROW_ON_ERROR,
        );

        $this->withServerToken()
            ->postJson(ItemContentModeration::ENDPOINT, $fixture)
            ->assertAccepted();

        $audit = ItemContentAudit::query()->sole();
        expect($audit->event_id)->toBe($fixture['event_id'])
            ->and($audit->metadata)->toBe($fixture['metadata'])
            ->and($audit->contentVersion->content)->toBe($fixture['content']);
    });

    it('stores identical content on a server once while keeping every event', function () {
        Queue::fake([ScanItemContentAuditJob::class]);
        $serverToken = ServerToken::factory()->create();
        $first = ItemContentModeration::payload(['content' => 'Shared text']);
        $samePlayer = ItemContentModeration::payload(['content' => 'Shared text']);
        $differentPlayer = ItemContentModeration::payload([
            'player' => ['uuid' => '123e4567-e89b-12d3-a456-426614174001', 'name' => 'AnotherPlayer'],
            'content' => 'Shared text',
        ]);
        $differentContent = ItemContentModeration::payload(['content' => 'Different text']);

        foreach ([$first, $samePlayer, $differentPlayer, $differentContent] as $payload) {
            $this->withServerToken($serverToken)->postJson(ItemContentModeration::ENDPOINT, $payload)->assertAccepted();
        }

        expect(ItemContentVersion::query()->orderBy('content')->pluck('occurrence_count', 'content')->all())
            ->toBe(['Different text' => 1, 'Shared text' => 3]);
        $this->assertDatabaseCount('minecraft_item_content_audits', 4);
        $this->assertDatabaseCount('minecraft_item_content_moderation_outbox', 4);
    });

    it('keeps the same content from different servers in separate versions', function () {
        Queue::fake([ScanItemContentAuditJob::class]);

        foreach (ServerToken::factory()->count(2)->create() as $serverToken) {
            $this->withServerToken($serverToken)
                ->postJson(ItemContentModeration::ENDPOINT, ItemContentModeration::payload(['content' => 'Shared text']))
                ->assertAccepted();
        }

        expect(ItemContentVersion::query()->pluck('occurrence_count')->all())->toBe([1, 1]);
    });

    it('restores an expired body and restarts clean retention when the content is seen again', function () {
        $this->travelTo('2026-12-08 14:00:00');
        config(['item_content_moderation.retention.clean_content_days' => 60]);
        Queue::fake([ScanItemContentAuditJob::class]);
        $serverToken = ServerToken::factory()->create();
        $this->withServerToken($serverToken)
            ->postJson(ItemContentModeration::ENDPOINT, ItemContentModeration::payload(['content' => 'Seen again']))
            ->assertAccepted();
        DB::table('minecraft_item_content_versions')->update([
            'scan_status' => 'clean',
            'content' => null,
            'content_fields' => null,
            'body_expired_at' => now(),
        ]);
        $this->travel(90)->days();

        $this->withServerToken($serverToken)
            ->postJson(ItemContentModeration::ENDPOINT, ItemContentModeration::payload(['content' => 'Seen again']))
            ->assertAccepted();

        expect(ItemContentVersion::query()->sole())
            ->content->toBe('Seen again')
            ->body_expired_at->toBeNull()
            ->occurrence_count->toBe(2)
            ->scan_status->toBe(ItemContentScanStatus::CLEAN);
        expect(ItemContentVersion::query()->sole()->content_expires_at->toDateTimeString())->toBe('2027-05-07 14:00:00');
    });

    it('rolls back the receipt and every row when storing the audit fails', function () {
        Queue::fake([ScanItemContentAuditJob::class]);
        $serverToken = ServerToken::factory()->create();
        $payload = ItemContentModeration::payload();
        $failOutboxInsert = true;
        DB::listen(function (QueryExecuted $query) use (&$failOutboxInsert): void {
            if ($failOutboxInsert && str_starts_with($query->sql, 'insert into `minecraft_item_content_moderation_outbox`')) {
                $failOutboxInsert = false;
                throw new RuntimeException('Outbox unavailable.');
            }
        });

        $this->withServerToken($serverToken)
            ->postJson(ItemContentModeration::ENDPOINT, $payload)
            ->assertInternalServerError();

        assertNoItemContentAuditStored();

        $this->withServerToken($serverToken)
            ->postJson(ItemContentModeration::ENDPOINT, $payload)
            ->assertAccepted();

        $this->assertDatabaseCount('minecraft_item_content_audits', 1);
        $this->assertDatabaseCount('minecraft_item_content_moderation_outbox', 1);
    });
});

describe('idempotency', function () {
    it('replays a retried event as accepted without storing it again', function () {
        Queue::fake([ScanItemContentAuditJob::class]);
        $serverToken = ServerToken::factory()->create();
        $payload = ItemContentModeration::payload();
        $this->withServerToken($serverToken)
            ->postJson(ItemContentModeration::ENDPOINT, $payload)
            ->assertAccepted()
            ->assertHeaderMissing('X-Server-Event-Replayed');

        $this->withServerToken($serverToken)
            ->postJson(ItemContentModeration::ENDPOINT, $payload)
            ->assertAccepted()
            ->assertExactJson(['status' => 'accepted'])
            ->assertHeader('X-Server-Event-Replayed', 'true');

        $this->assertDatabaseHas('event_receipts', [
            'event_type' => 'minecraft.item_content_audit',
            'response_status' => 202,
            'processing_payload' => null,
        ]);

        $this->assertDatabaseCount('minecraft_item_content_audits', 1);
        $this->assertDatabaseCount('minecraft_item_content_moderation_outbox', 1);
        expect(ItemContentVersion::query()->sole()->occurrence_count)->toBe(1);
    });

    it('rejects a reused event ID with different content and stores nothing for it', function () {
        Queue::fake([ScanItemContentAuditJob::class]);
        $serverToken = ServerToken::factory()->create();
        $payload = ItemContentModeration::payload();
        $this->withServerToken($serverToken)->postJson(ItemContentModeration::ENDPOINT, $payload)->assertAccepted();

        $this->withServerToken($serverToken)
            ->postJson(ItemContentModeration::ENDPOINT, [...$payload, 'content' => 'Changed text'])
            ->assertConflict();

        $this->assertDatabaseCount('minecraft_item_content_audits', 1);
        $this->assertDatabaseCount('minecraft_item_content_versions', 1);
        expect(ItemContentVersion::query()->sole())
            ->content->toBe('Original item text')
            ->occurrence_count->toBe(1);
    });

    it('treats the same event ID from two servers as two events', function () {
        Queue::fake([ScanItemContentAuditJob::class]);
        $payload = ItemContentModeration::payload();
        [$firstServer, $secondServer] = ServerToken::factory()->count(2)->create();

        $this->withServerToken($firstServer)->postJson(ItemContentModeration::ENDPOINT, $payload)->assertAccepted();
        $this->withServerToken($secondServer)
            ->postJson(ItemContentModeration::ENDPOINT, [...$payload, 'content' => 'Other server text'])
            ->assertAccepted()
            ->assertHeaderMissing('X-Server-Event-Processing');

        expect(ItemContentAudit::query()->orderBy('server_id')->pluck('server_id')->all())
            ->toBe([$firstServer->server_id, $secondServer->server_id]);
        $this->assertDatabaseCount('event_receipts', 2);
    });
});

describe('moderation pipeline', function () {
    it('flags matching content in a structured alert and notifies Discord only for high severity', function (
        string $blaspSeverity,
        SecurityAlertSeverity $severity,
        int $notificationCount,
    ) {
        Queue::fake([ScanItemContentAuditJob::class]);
        Notification::fake();
        config(['discord.webhook_security_alert_channel' => 'https://discord.example.test/security-alerts']);
        $payload = ItemContentModeration::payload([
            'content' => 'Public line: café ☕; do not copy this content into an alert.',
        ]);
        ItemContentModeration::fakeBlaspDetections([$payload['content'] => $blaspSeverity]);
        $this->withServerToken()->postJson(ItemContentModeration::ENDPOINT, $payload)->assertAccepted();

        scanPendingItemContentAudits();

        $alert = SecurityAlert::query()->sole();
        expect($alert->severity)->toBe($severity)
            ->and($alert->type)->toBe('minecraft.content_moderation');
        expect($alert->evidence['findings'][0])->toMatchArray([
            'rule_identifier' => 'blasp.profanity',
            'category' => 'profanity',
            'severity' => $severity->value,
            'provider' => 'blasp',
            'field_path' => 'book.pages[0]',
        ]);
        expect(json_encode($alert->evidence, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE))->not->toContain($payload['content'])
            ->and($alert->deduplication_key)->not->toContain($payload['content']);
        expect(ItemContentAudit::query()->sole())
            ->moderation_status->toBe(ItemContentScanStatus::FLAGGED)
            ->security_alert_id->toBe($alert->id);
        Notification::assertSentToTimes($alert, SecurityAlertCreatedNotification::class, $notificationCount);
    })->with([
        'moderate severity' => ['moderate', SecurityAlertSeverity::LOW, 0],
        'high severity' => ['high', SecurityAlertSeverity::MEDIUM, 0],
        'extreme severity' => ['extreme', SecurityAlertSeverity::HIGH, 1],
    ]);

    it('links OpenAI findings to the book field that matched', function () {
        Http::preventStrayRequests();
        Queue::fake([ScanItemContentAuditJob::class]);
        Notification::fake();
        config([
            'item_content_moderation.openai.enabled' => true,
            'item_content_moderation.openai.api_key' => 'test-key',
            'item_content_moderation.openai.model' => 'omni-moderation-test',
            'discord.webhook_security_alert_channel' => 'https://discord.example.test/security-alerts',
        ]);
        ItemContentModeration::fakeBlaspDetections([]);
        Http::fake(['https://api.openai.com/v1/moderations' => Http::response(['results' => [
            ['categories' => ['hate' => false], 'category_scores' => ['hate' => 0.01]],
            ['categories' => ['hate' => false], 'category_scores' => ['hate' => 0.02]],
            ['categories' => ['hate' => true], 'category_scores' => ['hate' => 0.98]],
        ]])]);
        $this->withServerToken()
            ->postJson(ItemContentModeration::ENDPOINT, ItemContentModeration::payload([
                'content' => 'A calm page',
                'text_fields' => ['book.pages[0]' => 'A calm page', 'book.title' => 'Targeted text', 'book.author' => 'Builder'],
            ]))
            ->assertAccepted();

        scanPendingItemContentAudits();

        $version = ItemContentAudit::query()->sole()->contentVersion;
        expect($version->findings)->toHaveCount(1)
            ->and($version->findings[0])->toMatchArray([
                'provider' => 'openai',
                'model' => 'omni-moderation-test',
                'category' => 'hate',
                'severity' => 'high',
                'field_path' => 'book.title',
                'score' => 0.98,
            ])
            ->and($version->moderation_results)->toHaveCount(6);
        Http::assertSent(fn ($request): bool => $request['input'] === ['Builder', 'A calm page', 'Targeted text']);
        $alert = SecurityAlert::query()->sole();
        expect($alert->detector)->toBe('item_content.moderation')
            ->and($alert->evidence['findings'][0]['field_path'])->toBe('book.title');
        Notification::assertSentToTimes($alert, SecurityAlertCreatedNotification::class, 1);
    });

    it('marks content failed and retries instead of clean when OpenAI is rate limited', function () {
        Http::preventStrayRequests();
        Queue::fake([ScanItemContentAuditJob::class]);
        config([
            'item_content_moderation.openai.enabled' => true,
            'item_content_moderation.openai.api_key' => 'test-key',
        ]);
        ItemContentModeration::fakeBlaspDetections([]);
        Http::fake(['https://api.openai.com/v1/moderations' => Http::response(['error' => 'rate limited'], 429)]);
        $this->withServerToken()->postJson(ItemContentModeration::ENDPOINT, ItemContentModeration::payload())->assertAccepted();

        scanPendingItemContentAudits();

        $audit = ItemContentAudit::query()->sole();
        expect($audit->moderation_status)->toBe(ItemContentScanStatus::FAILED)
            ->and($audit->contentVersion->scan_status)->toBe(ItemContentScanStatus::FAILED);
        expect(ItemContentModeration::outbox($audit->id))
            ->status->toBe('pending')
            ->last_error->toBe('Moderation failed: OpenAI HTTP 429 rate limit');
        $this->assertDatabaseCount('security_alerts', 0);
    });

    it('groups events with the same server content and finding categories into one alert', function () {
        Queue::fake([ScanItemContentAuditJob::class]);
        Notification::fake();
        config(['discord.webhook_security_alert_channel' => 'https://discord.example.test/security-alerts']);
        ItemContentModeration::fakeBlaspDetections([
            'A trigger phrase' => 'extreme',
            'A trigger phrase today' => 'extreme',
        ]);
        $serverToken = ServerToken::factory()->create();
        foreach ([
            ItemContentModeration::payload(['content' => 'A trigger phrase']),
            ItemContentModeration::payload(['content' => 'A trigger phrase']),
            ItemContentModeration::payload(['content' => 'A trigger phrase today']),
            ItemContentModeration::payload([
                'player' => ['uuid' => '123e4567-e89b-12d3-a456-426614174001', 'name' => 'DifferentPlayer'],
                'content' => 'A trigger phrase',
            ]),
        ] as $payload) {
            $this->withServerToken($serverToken)->postJson(ItemContentModeration::ENDPOINT, $payload)->assertAccepted();
        }

        scanPendingItemContentAudits();

        $alerts = SecurityAlert::query()->get();
        expect($alerts->pluck('occurrence_count')->sort()->values()->all())->toBe([1, 3]);
        foreach ($alerts as $alert) {
            Notification::assertSentToTimes($alert, SecurityAlertCreatedNotification::class, 1);
        }
    });
});
