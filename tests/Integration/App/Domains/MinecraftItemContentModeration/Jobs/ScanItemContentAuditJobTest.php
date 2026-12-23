<?php

use App\Core\Data\JobQueue;
use App\Domains\MinecraftItemContentModeration\Data\ItemContentScanStatus;
use App\Domains\MinecraftItemContentModeration\Jobs\ScanItemContentAuditJob;
use App\Domains\MinecraftItemContentModeration\Services\ItemContentModerationService;
use App\Domains\SecurityAlerts\Data\SecurityAlertSeverity;
use App\Domains\SecurityAlerts\Notifications\SecurityAlertCreatedNotification;
use App\Domains\SecurityAlerts\Services\SecurityAlertService;
use App\Models\ItemContentAudit;
use App\Models\ItemContentVersion;
use App\Models\SecurityAlert;
use Blaspsoft\Blasp\Facades\Blasp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Tests\Support\ItemContentModeration;

/**
 * An audit whose outbox entry has been dispatched with the given attempt token.
 *
 * @param  array<string, mixed>  $version
 * @param  array<string, mixed>  $audit
 */
function dispatchedItemContentAudit(
    string $attemptToken = '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d',
    array $version = [],
    array $audit = [],
    string $content = 'Original item text',
    ?ItemContentVersion $existingVersion = null,
): ItemContentAudit {
    return ItemContentModeration::auditWithOutbox(
        outbox: [
            'status' => 'dispatched',
            'attempt_count' => 1,
            'attempt_token' => $attemptToken,
            'dispatched_at' => now(),
        ],
        version: $version,
        audit: $audit,
        content: $content,
        existingVersion: $existingVersion,
    );
}

function runItemContentScan(
    ScanItemContentAuditJob $job,
    ?ItemContentModerationService $moderation = null,
    ?SecurityAlertService $securityAlerts = null,
): void {
    $job->handle(
        $moderation ?? app(ItemContentModerationService::class),
        $securityAlerts ?? app(SecurityAlertService::class),
    );
}

/**
 * @param  list<array<string, mixed>>  $findings
 * @return array{results: list<array<string, mixed>>, findings: list<array<string, mixed>>}
 */
function itemContentScanResult(array $findings = []): array
{
    return [
        'results' => [[
            'provider' => 'blasp',
            'model' => 'blasp-english',
            'field_path' => 'book.pages[0]',
            'category_results' => ['profanity' => ['flagged' => $findings !== [], 'match_count' => count($findings)]],
            'scanned_at' => '2026-12-08T14:00:00+00:00',
            'findings' => [],
        ]],
        'findings' => $findings,
    ];
}

it('runs on the default queue', function () {
    expect((new ScanItemContentAuditJob('0b6c3a1d-2e4f-4a5b-8c7d-9e0f1a2b3c4d', 'token'))->queue)
        ->toBe(JobQueue::DEFAULT->value);
});

it('skips and logs a legacy job without an attempt token', function () {
    Log::spy();
    $audit = dispatchedItemContentAudit();
    Blasp::fake();

    runItemContentScan(new ScanItemContentAuditJob($audit->id));

    Blasp::assertCheckedTimes(0);
    expect(ItemContentModeration::outbox($audit->id)->status)->toBe('dispatched');
    Log::shouldHaveReceived('warning')
        ->with('Item content moderation job was skipped because it has no attempt token.', ['audit_id' => $audit->id])
        ->once();
});

it('marks clean content clean, completes the attempt and schedules clean retention', function () {
    $this->travelTo('2026-12-08 14:00:00');
    config(['item_content_moderation.retention.clean_content_days' => 60]);
    $audit = dispatchedItemContentAudit(version: ['last_seen_at' => now()->subDay()], content: 'A calm place to build.');

    runItemContentScan(new ScanItemContentAuditJob($audit->id, '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d'));

    $version = $audit->contentVersion->fresh();
    expect($version->scan_status)->toBe(ItemContentScanStatus::CLEAN)
        ->and($version->findings)->toBe([])
        ->and($version->severity)->toBeNull()
        ->and($version->moderation_results)->toHaveCount(1)
        ->and($version->content_expires_at->toDateTimeString())->toBe('2027-02-05 14:00:00');
    expect($audit->fresh()->moderation_status)->toBe(ItemContentScanStatus::CLEAN);
    expect(ItemContentModeration::outbox($audit->id))
        ->status->toBe('completed')
        ->attempt_token->toBeNull()
        ->processing_started_at->toBeNull()
        ->last_error->toBeNull();
    $this->assertDatabaseCount('security_alerts', 0);
});

it('flags matching content, links a new alert and schedules flagged retention', function () {
    $this->travelTo('2026-12-08 14:00:00');
    Notification::fake();
    config([
        'discord.webhook_security_alert_channel' => 'https://discord.example.test/security-alerts',
        'item_content_moderation.retention.flagged_content_days' => 360,
    ]);
    ItemContentModeration::fakeBlaspDetections(['A trigger phrase' => 'extreme']);
    $audit = dispatchedItemContentAudit(content: 'A trigger phrase');

    runItemContentScan(new ScanItemContentAuditJob($audit->id, '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d'));

    $version = $audit->contentVersion->fresh();
    expect($version->scan_status)->toBe(ItemContentScanStatus::FLAGGED)
        ->and($version->severity)->toBe(SecurityAlertSeverity::HIGH)
        ->and($version->content_expires_at->toDateTimeString())->toBe('2027-12-03 14:00:00');
    $alert = SecurityAlert::query()->sole();
    expect($alert)
        ->event_id->toBe($audit->event_id)
        ->type->toBe('minecraft.content_moderation')
        ->detector->toBe('item_content.blasp')
        ->severity->toBe(SecurityAlertSeverity::HIGH)
        ->title->toBe('Item content matched moderation rules')
        ->description->toBe('Item content matched 1 moderation rule(s).');
    expect($alert->evidence)->toMatchArray([
        'audit_id' => $audit->id,
        'content_version_id' => $version->id,
        'content_hash' => $version->content_hash,
        'content_type' => 'book',
    ]);
    expect(json_encode($alert->evidence, JSON_THROW_ON_ERROR))->not->toContain('A trigger phrase');
    expect($audit->fresh())
        ->security_alert_id->toBe($alert->id)
        ->moderation_status->toBe(ItemContentScanStatus::FLAGGED);
    expect(ItemContentModeration::outbox($audit->id)->status)->toBe('completed');
    Notification::assertSentToTimes($alert, SecurityAlertCreatedNotification::class, 1);
});

it('uses the highest finding severity and the moderation detector when OpenAI contributed', function () {
    $audit = dispatchedItemContentAudit();
    $moderation = Mockery::mock(ItemContentModerationService::class);
    $moderation->shouldReceive('scan')->once()->andReturn(itemContentScanResult([
        ['category' => 'profanity', 'severity' => 'low', 'provider' => 'blasp', 'field_path' => 'book.pages[0]'],
        ['category' => 'hate', 'severity' => 'critical', 'provider' => 'openai', 'field_path' => 'book.pages[0]'],
        ['category' => 'harassment', 'severity' => 'medium', 'provider' => 'openai', 'field_path' => 'book.pages[0]'],
    ]));

    runItemContentScan(new ScanItemContentAuditJob($audit->id, '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d'), $moderation);

    expect($audit->contentVersion->fresh()->severity)->toBe(SecurityAlertSeverity::CRITICAL);
    expect(SecurityAlert::query()->sole())
        ->severity->toBe(SecurityAlertSeverity::CRITICAL)
        ->detector->toBe('item_content.moderation')
        ->description->toBe('Item content matched 3 moderation rule(s).');
});

it('derives text fields for legacy versions from the stored content and metadata', function (
    string $contentType,
    string $content,
    array $metadata,
    array $expectedFields,
) {
    $audit = dispatchedItemContentAudit(
        version: ['content_type' => $contentType],
        audit: ['metadata' => $metadata],
        content: $content,
    );
    $moderation = Mockery::mock(ItemContentModerationService::class);
    $moderation->shouldReceive('scan')->once()->with($expectedFields)->andReturn(itemContentScanResult());

    runItemContentScan(new ScanItemContentAuditJob($audit->id, '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d'), $moderation);

    expect(ItemContentModeration::outbox($audit->id)->status)->toBe('completed');
})->with([
    'sign lines' => ['sign', "first\nsecond", ['x' => 1, 'y' => 2, 'z' => 3], [
        'sign.lines[0]' => 'first',
        'sign.lines[1]' => 'second',
    ]],
    'book pages with title and author' => ['book', "page one\npage two", ['page_count' => 2, 'title' => 'Notes', 'author' => 'Builder'], [
        'book.pages[0]' => 'page one',
        'book.pages[1]' => 'page two',
        'book.title' => 'Notes',
        'book.author' => 'Builder',
    ]],
    'book without title or author' => ['book', 'only page', ['page_count' => 1], [
        'book.pages[0]' => 'only page',
    ]],
    'item rename' => ['item_rename', 'Shiny sword', ['item_type' => 'DIAMOND_SWORD', 'quantity' => 1], [
        'item.custom_name' => 'Shiny sword',
    ]],
]);

it('scans each stored content field when the version has explicit fields', function () {
    $fields = ['book.author' => 'Builder', 'book.pages[0]' => 'A calm page', 'book.title' => 'Targeted text'];
    $version = ItemContentVersion::factory()->create([
        'content' => 'A calm page',
        'content_fields' => $fields,
        'content_hash' => hash('sha256', json_encode($fields, JSON_THROW_ON_ERROR)),
    ]);
    $audit = dispatchedItemContentAudit(existingVersion: $version);
    $moderation = Mockery::mock(ItemContentModerationService::class);
    $moderation->shouldReceive('scan')->once()->with($fields)->andReturn(itemContentScanResult());

    runItemContentScan(new ScanItemContentAuditJob($audit->id, '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d'), $moderation);

    expect($version->fresh()->scan_status)->toBe(ItemContentScanStatus::CLEAN);
});

it('lets a worker claim a job before its dispatch is marked as dispatched', function () {
    $audit = dispatchedItemContentAudit();
    DB::table('minecraft_item_content_moderation_outbox')->where('audit_id', $audit->id)->update(['status' => 'dispatching']);
    Blasp::fake();

    runItemContentScan(new ScanItemContentAuditJob($audit->id, '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d'));

    Blasp::assertCheckedTimes(1);
    expect(ItemContentModeration::outbox($audit->id)->status)->toBe('completed');
});

it('processes a duplicate delivery of the same attempt only once', function () {
    Notification::fake();
    config(['discord.webhook_security_alert_channel' => 'https://discord.example.test/security-alerts']);
    ItemContentModeration::fakeBlaspDetections(['A trigger phrase' => 'extreme']);
    $audit = dispatchedItemContentAudit(content: 'A trigger phrase');
    $job = new ScanItemContentAuditJob($audit->id, '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d');

    runItemContentScan($job);
    runItemContentScan($job);

    Blasp::assertCheckedTimes(1);
    expect(SecurityAlert::query()->sole()->occurrence_count)->toBe(1);
    Notification::assertSentTimes(SecurityAlertCreatedNotification::class, 1);
    expect(ItemContentModeration::outbox($audit->id)->status)->toBe('completed');
});

it('does not scan an attempt that another worker is already processing', function () {
    $this->travelTo('2026-12-08 14:00:00');
    $audit = dispatchedItemContentAudit();
    DB::table('minecraft_item_content_moderation_outbox')
        ->where('audit_id', $audit->id)
        ->update(['status' => 'processing', 'processing_started_at' => now()->subMinute()]);
    Blasp::fake();

    runItemContentScan(new ScanItemContentAuditJob($audit->id, '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d'));

    Blasp::assertCheckedTimes(0);
    expect(ItemContentModeration::outbox($audit->id))
        ->status->toBe('processing')
        ->processing_started_at->toBe('2026-12-08 13:59:00.000000');
});

it('does not let a delayed job claim a newer dispatch attempt', function () {
    $audit = dispatchedItemContentAudit(attemptToken: '0b6c3a1d-2e4f-4a5b-8c7d-9e0f1a2b3c4d');
    Blasp::fake();

    runItemContentScan(new ScanItemContentAuditJob($audit->id, '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d'));

    Blasp::assertCheckedTimes(0);
    expect(ItemContentModeration::outbox($audit->id))
        ->status->toBe('dispatched')
        ->attempt_token->toBe('0b6c3a1d-2e4f-4a5b-8c7d-9e0f1a2b3c4d')
        ->processing_started_at->toBeNull();
});

it('does not let a worker whose attempt was recovered mid-scan complete the newer attempt', function () {
    $audit = dispatchedItemContentAudit();
    $moderation = Mockery::mock(ItemContentModerationService::class);
    $moderation->shouldReceive('scan')->once()->andReturnUsing(function () use ($audit): array {
        DB::table('minecraft_item_content_moderation_outbox')->where('audit_id', $audit->id)->update([
            'status' => 'dispatched',
            'attempt_count' => 2,
            'attempt_token' => '0b6c3a1d-2e4f-4a5b-8c7d-9e0f1a2b3c4d',
            'processing_started_at' => null,
        ]);

        return itemContentScanResult();
    });

    runItemContentScan(new ScanItemContentAuditJob($audit->id, '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d'), $moderation);

    expect(ItemContentModeration::outbox($audit->id))
        ->status->toBe('dispatched')
        ->attempt_count->toBe(2)
        ->attempt_token->toBe('0b6c3a1d-2e4f-4a5b-8c7d-9e0f1a2b3c4d');
    expect($audit->fresh()->moderation_status)->toBe(ItemContentScanStatus::PENDING);
    expect($audit->contentVersion->fresh()->scan_status)->toBe(ItemContentScanStatus::PENDING);
});

it('keeps the original content and schedules a retry when the scan fails', function () {
    $this->travelTo('2026-12-08 14:00:00');
    $audit = dispatchedItemContentAudit(content: 'Sensitive original text');
    $moderation = Mockery::mock(ItemContentModerationService::class);
    $moderation->shouldReceive('scan')->once()->andThrow(new RuntimeException('Sensitive original text'));
    $securityAlerts = Mockery::mock(SecurityAlertService::class);
    $securityAlerts->shouldNotReceive('createOrGroup');

    runItemContentScan(
        new ScanItemContentAuditJob($audit->id, '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d'),
        $moderation,
        $securityAlerts,
    );

    $version = $audit->contentVersion->fresh();
    expect($version)
        ->content->toBe('Sensitive original text')
        ->scan_status->toBe(ItemContentScanStatus::FAILED)
        ->findings->toBe([])
        ->severity->toBeNull();
    expect($audit->fresh()->moderation_status)->toBe(ItemContentScanStatus::FAILED);
    expect(ItemContentModeration::outbox($audit->id))
        ->status->toBe('pending')
        ->attempt_token->toBeNull()
        ->next_attempt_at->toBe('2026-12-08 14:00:05.000000')
        ->last_error->toBe('Moderation failed: RuntimeException');
});

it('fails a pending scan whose content body has already expired', function () {
    $audit = dispatchedItemContentAudit(version: ['content' => null, 'body_expired_at' => now()]);
    $moderation = Mockery::mock(ItemContentModerationService::class);
    $moderation->shouldNotReceive('scan');

    runItemContentScan(new ScanItemContentAuditJob($audit->id, '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d'), $moderation);

    expect(ItemContentModeration::outbox($audit->id))
        ->status->toBe('pending')
        ->last_error->toBe('Moderation failed: LogicException');
    expect($audit->fresh()->moderation_status)->toBe(ItemContentScanStatus::FAILED);
});

it('throws when the job has no outbox entry at all', function () {
    $job = new ScanItemContentAuditJob('0b6c3a1d-2e4f-4a5b-8c7d-9e0f1a2b3c4d', '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d');

    expect(fn () => runItemContentScan($job))
        ->toThrow(LogicException::class, 'The item content moderation outbox entry is missing.');
});

it('reuses a completed clean scan for a new audit without rescanning', function () {
    $version = ItemContentVersion::factory()->create([
        'scan_status' => 'clean',
        'findings' => [],
        'moderation_results' => [['provider' => 'blasp']],
    ]);
    $audit = dispatchedItemContentAudit(existingVersion: $version);
    $moderation = Mockery::mock(ItemContentModerationService::class);
    $moderation->shouldNotReceive('scan');
    $securityAlerts = Mockery::mock(SecurityAlertService::class);
    $securityAlerts->shouldNotReceive('createOrGroup');

    runItemContentScan(
        new ScanItemContentAuditJob($audit->id, '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d'),
        $moderation,
        $securityAlerts,
    );

    expect($audit->fresh()->moderation_status)->toBe(ItemContentScanStatus::CLEAN);
    expect($version->fresh()->moderation_results)->toBe([['provider' => 'blasp']]);
    expect(ItemContentModeration::outbox($audit->id)->status)->toBe('completed');
});

it('reuses a completed flagged scan for a new audit and groups it into the open alert', function () {
    Notification::fake();
    config(['discord.webhook_security_alert_channel' => 'https://discord.example.test/security-alerts']);
    ItemContentModeration::fakeBlaspDetections(['A trigger phrase' => 'extreme']);
    $firstAudit = dispatchedItemContentAudit(content: 'A trigger phrase');
    runItemContentScan(new ScanItemContentAuditJob($firstAudit->id, '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d'));
    $secondAudit = dispatchedItemContentAudit(
        attemptToken: '0b6c3a1d-2e4f-4a5b-8c7d-9e0f1a2b3c4d',
        existingVersion: $firstAudit->contentVersion,
    );
    $moderation = Mockery::mock(ItemContentModerationService::class);
    $moderation->shouldNotReceive('scan');

    runItemContentScan(new ScanItemContentAuditJob($secondAudit->id, '0b6c3a1d-2e4f-4a5b-8c7d-9e0f1a2b3c4d'), $moderation);

    $alert = SecurityAlert::query()->sole();
    expect($alert->occurrence_count)->toBe(2);
    expect($secondAudit->fresh())
        ->security_alert_id->toBe($alert->id)
        ->moderation_status->toBe(ItemContentScanStatus::FLAGGED);
    Notification::assertSentToTimes($alert, SecurityAlertCreatedNotification::class, 1);
});
