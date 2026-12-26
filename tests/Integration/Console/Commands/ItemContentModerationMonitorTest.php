<?php

use Illuminate\Support\Facades\Notification;
use Tests\Support\ItemContentModeration;

it('prints the moderation backlog without creating a staff alert', function () {
    $this->travelTo('2026-12-08 14:00:00');
    config(['discord.webhook_security_alert_channel' => 'https://discord.example.test/security-alerts']);
    Notification::fake();
    ItemContentModeration::auditWithOutbox(['created_at' => now()->subMinutes(20)]);
    ItemContentModeration::auditWithOutbox([
        'status' => 'dispatched',
        'attempt_count' => 1,
        'dispatched_at' => now()->subMinutes(20),
    ]);

    $this->artisan('item-content-audits:monitor')
        ->expectsTable(['Metric', 'Count'], [
            ['Pending scans older than threshold', 1],
            ['Dispatched scans not started before timeout', 1],
            ['Repeated moderation failures', 0],
            ['Outbox entries over retry limit', 0],
            ['OpenAI rate-limit errors', 0],
            ['OpenAI timeout errors', 0],
        ])
        ->assertSuccessful();

    $this->assertDatabaseCount('security_alerts', 0);
    Notification::assertNothingSent();
});
