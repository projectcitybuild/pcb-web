<?php

use App\Core\Data\JobQueue;
use App\Domains\MinecraftItemContentModeration\Jobs\PruneExpiredItemContentData;
use App\Models\ItemContentAudit;
use App\Models\ItemContentVersion;
use App\Models\SecurityAlert;
use Illuminate\Support\Str;

beforeEach(function () {
    config([
        'item_content_moderation.retention.clean_content_days' => 60,
        'item_content_moderation.retention.flagged_content_days' => 360,
        'item_content_moderation.retention.clean_audit_event_days' => 120,
        'item_content_moderation.retention.flagged_audit_event_days' => 360,
    ]);
});

it('runs on the maintenance queue', function () {
    expect((new PruneExpiredItemContentData)->queue)->toBe(JobQueue::MAINTENANCE->value);
});

it('expires a content body once its retention period has passed', function (
    string $scanStatus,
    ?string $severity,
    int $ageInSeconds,
    bool $expectExpired,
) {
    $this->travelTo('2026-12-08 14:00:00');
    $version = ItemContentVersion::factory()->create([
        'content' => 'Retained text',
        'scan_status' => $scanStatus,
        'severity' => $severity,
        'last_seen_at' => now()->subSeconds($ageInSeconds),
    ]);

    (new PruneExpiredItemContentData)->handle();

    $version->refresh();
    if ($expectExpired) {
        expect($version->content)->toBeNull()
            ->and($version->content_fields)->toBeNull()
            ->and($version->body_expired_at->toDateTimeString())->toBe('2026-12-08 14:00:00');
    } else {
        expect($version->content)->toBe('Retained text')
            ->and($version->body_expired_at)->toBeNull();
    }
})->with([
    'clean at its 60 day retention' => ['clean', null, 60 * 86400, true],
    'clean a second before its retention' => ['clean', null, 60 * 86400 - 1, false],
    'medium flagged at its 360 day retention' => ['flagged', 'medium', 360 * 86400, true],
    'medium flagged after the clean retention only' => ['flagged', 'medium', 200 * 86400, false],
    'pending scan, however old' => ['pending', null, 1000 * 86400, false],
    'failed scan, however old' => ['failed', null, 1000 * 86400, false],
]);

it('sets the content expiry from the last time the content was seen', function () {
    $this->travelTo('2026-12-08 14:00:00');
    $version = ItemContentVersion::factory()->create([
        'scan_status' => 'clean',
        'last_seen_at' => '2026-10-01 09:30:00',
    ]);

    (new PruneExpiredItemContentData)->handle();

    expect($version->fresh()->content_expires_at->toDateTimeString())->toBe('2026-11-30 09:30:00');
});

it('deletes audit events once their retention period has passed', function (
    string $scanStatus,
    int $ageInSeconds,
    bool $expectDeleted,
) {
    $this->travelTo('2026-12-08 14:00:00');
    $version = ItemContentVersion::factory()->create(['scan_status' => $scanStatus, 'severity' => $scanStatus === 'flagged' ? 'low' : null]);
    $audit = ItemContentAudit::factory()->create([
        'server_id' => $version->server_id,
        'content_version_id' => $version->id,
        'created_at' => now()->subSeconds($ageInSeconds),
    ]);

    (new PruneExpiredItemContentData)->handle();

    expect(ItemContentAudit::query()->whereKey($audit->id)->exists())->toBe(! $expectDeleted);
    $this->assertModelExists($version);
})->with([
    'clean at its 120 day retention' => ['clean', 120 * 86400, true],
    'clean a second before its retention' => ['clean', 120 * 86400 - 1, false],
    'flagged at its 360 day retention' => ['flagged', 360 * 86400, true],
    'flagged after the clean retention only' => ['flagged', 200 * 86400, false],
    'pending scan, however old' => ['pending', 1000 * 86400, false],
]);

it('keeps high-severity content and events while their alert is unresolved', function (
    string $severity,
    ?string $alertStatus,
    bool $expectPruned,
) {
    $this->travelTo('2026-12-08 14:00:00');
    config([
        'item_content_moderation.retention.flagged_content_days' => 0,
        'item_content_moderation.retention.flagged_audit_event_days' => 0,
    ]);
    $version = ItemContentVersion::factory()->create([
        'scan_status' => 'flagged',
        'severity' => $severity,
        'last_seen_at' => now()->subDay(),
    ]);
    $alert = $alertStatus === null ? null : SecurityAlert::factory()->create([
        'status' => $alertStatus,
        'active_deduplication_key' => $alertStatus === 'closed' ? null : 'item-content-moderation:key',
    ]);
    $audit = ItemContentAudit::factory()->create([
        'server_id' => $version->server_id,
        'content_version_id' => $version->id,
        'security_alert_id' => $alert?->id,
        'created_at' => now()->subDay(),
    ]);

    (new PruneExpiredItemContentData)->handle();

    expect($version->fresh()->content === null)->toBe($expectPruned);
    expect(ItemContentAudit::query()->whereKey($audit->id)->exists())->toBe(! $expectPruned);
})->with([
    'high with an open alert' => ['high', 'open', false],
    'critical with an investigating alert' => ['critical', 'investigating', false],
    'high without a linked alert' => ['high', null, false],
    'high with a closed alert' => ['high', 'closed', true],
    'medium without a linked alert' => ['medium', null, true],
]);

it('prunes expired rows that come after a full batch of rows held by unresolved alerts', function () {
    $this->travelTo('2026-12-08 14:00:00');
    config([
        'item_content_moderation.retention.flagged_content_days' => 0,
        'item_content_moderation.retention.flagged_audit_event_days' => 0,
    ]);
    $alert = SecurityAlert::factory()->create(['status' => 'open']);
    $heldVersions = ItemContentVersion::factory()->count(251)->create([
        'id' => fn () => '00000000-'.substr((string) Str::uuid(), 9),
        'scan_status' => 'flagged',
        'severity' => 'high',
        'last_seen_at' => now()->subDay(),
    ]);
    $heldVersions->each(fn (ItemContentVersion $version) => ItemContentAudit::factory()->create([
        'id' => '00000000-'.substr((string) Str::uuid(), 9),
        'server_id' => $version->server_id,
        'content_version_id' => $version->id,
        'security_alert_id' => $alert->id,
        'created_at' => now()->subDay(),
    ]));
    $expiredVersion = ItemContentVersion::factory()->create([
        'id' => 'ffffffff-'.substr((string) Str::uuid(), 9),
        'scan_status' => 'flagged',
        'severity' => 'low',
        'last_seen_at' => now()->subDay(),
    ]);
    $expiredAudit = ItemContentAudit::factory()->create([
        'id' => 'ffffffff-'.substr((string) Str::uuid(), 9),
        'server_id' => $expiredVersion->server_id,
        'content_version_id' => $expiredVersion->id,
        'created_at' => now()->subDay(),
    ]);

    (new PruneExpiredItemContentData)->handle();

    expect($expiredVersion->fresh()->content)->toBeNull();
    $this->assertModelMissing($expiredAudit);
    expect(ItemContentVersion::query()->whereKey($heldVersions->modelKeys())->whereNotNull('content')->count())->toBe(251);
    $this->assertDatabaseCount('minecraft_item_content_audits', 251);
});
