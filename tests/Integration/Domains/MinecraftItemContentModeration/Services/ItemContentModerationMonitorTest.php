<?php

use App\Domains\MinecraftItemContentModeration\Services\ItemContentModerationMonitor;
use Illuminate\Support\Facades\Log;
use Tests\Support\ItemContentModeration;

it('counts outstanding work and provider failures at their thresholds and logs a warning', function () {
    $this->travelTo('2026-12-08 14:00:00');
    Log::spy();
    ItemContentModeration::auditWithOutbox(['created_at' => now()->subMinutes(10)]);
    ItemContentModeration::auditWithOutbox([
        'created_at' => now()->subSeconds(599),
        'attempt_count' => 3,
        'last_error' => 'Moderation failed: OpenAI HTTP 429 rate limit',
    ]);
    ItemContentModeration::auditWithOutbox([
        'status' => 'dispatched',
        'attempt_count' => 1,
        'dispatched_at' => now()->subMinutes(5),
    ]);
    ItemContentModeration::auditWithOutbox([
        'status' => 'dispatched',
        'attempt_count' => 1,
        'dispatched_at' => now()->subSeconds(299),
    ]);
    ItemContentModeration::auditWithOutbox([
        'status' => 'failed',
        'attempt_count' => 10,
        'last_error' => 'Moderation failed: OpenAI timeout or connection failure',
    ]);
    ItemContentModeration::auditWithOutbox(['status' => 'completed', 'attempt_count' => 5]);

    $metrics = app(ItemContentModerationMonitor::class)->monitor();

    $expected = [
        'Pending scans older than threshold' => 1,
        'Dispatched scans not started before timeout' => 1,
        'Repeated moderation failures' => 2,
        'Outbox entries over retry limit' => 1,
        'OpenAI rate-limit errors' => 1,
        'OpenAI timeout errors' => 1,
    ];
    expect($metrics)->toBe($expected);
    Log::shouldHaveReceived('warning')
        ->with('Item content moderation monitoring found outstanding work or failures.', $expected)
        ->once();
});

it('reports zero counts without logging when there is no outstanding work', function () {
    Log::spy();
    ItemContentModeration::auditWithOutbox(['status' => 'completed', 'attempt_count' => 1]);

    $metrics = app(ItemContentModerationMonitor::class)->monitor();

    expect(array_sum($metrics))->toBe(0);
    Log::shouldNotHaveReceived('warning');
});
