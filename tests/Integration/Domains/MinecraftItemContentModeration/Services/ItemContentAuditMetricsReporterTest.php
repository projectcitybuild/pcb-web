<?php

use App\Domains\MinecraftItemContentModeration\Services\ItemContentAuditMetricsReporter;
use App\Models\ItemContentVersion;
use App\Models\SecurityAlert;

it('reports storage, deduplication and grouped alert metrics', function () {
    ItemContentVersion::factory()->create(['content' => 'abc', 'scan_status' => 'clean', 'occurrence_count' => 3]);
    ItemContentVersion::factory()->create([
        'content' => null,
        'body_expired_at' => now(),
        'scan_status' => 'flagged',
        'severity' => 'medium',
        'occurrence_count' => 1,
    ]);
    ItemContentVersion::factory()->create(['content' => 'hello', 'scan_status' => 'pending', 'occurrence_count' => 1]);
    SecurityAlert::factory()->create(['detector' => 'item_content.blasp', 'occurrence_count' => 4]);
    SecurityAlert::factory()->create(['detector' => 'item_content.moderation', 'occurrence_count' => 1]);
    SecurityAlert::factory()->create(['detector' => 'item_content.local_rules', 'occurrence_count' => 2]);
    SecurityAlert::factory()->create(['detector' => 'watchdog.invalid_item', 'occurrence_count' => 10]);

    $metrics = app(ItemContentAuditMetricsReporter::class)->metrics();

    expect($metrics)->toBe([
        'Total audit events received' => 5,
        'Unique content versions' => 3,
        'Deduplication ratio' => '40.00%',
        'Clean content versions' => 1,
        'Flagged content versions' => 1,
        'Expired content bodies' => 1,
        'Approximate content body bytes' => 8,
        'Alerts grouped by deduplication' => 4,
    ]);
});

it('reports a zero deduplication ratio when no events were received', function () {
    $metrics = app(ItemContentAuditMetricsReporter::class)->metrics();

    expect($metrics['Total audit events received'])->toBe(0)
        ->and($metrics['Deduplication ratio'])->toBe('0.00%');
});
