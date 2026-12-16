<?php

use App\Models\ItemContentAudit;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

it('reports moderation backlog metrics without creating a staff alert', function () {
    $this->travelTo('2026-12-08 14:00:00');
    config(['discord.webhook_security_alert_channel' => 'https://discord.example.test/security-alerts']);
    Notification::fake();

    $audit = ItemContentAudit::factory()->create([
        'created_at' => now()->subMinutes(20),
        'updated_at' => now()->subMinutes(20),
    ]);
    DB::table('item_content_moderation_outbox')->insert([
        'audit_id' => $audit->id,
        'status' => 'pending',
        'attempt_count' => 0,
        'next_attempt_at' => now()->subMinutes(20),
        'created_at' => now()->subMinutes(20),
        'updated_at' => now()->subMinutes(20),
    ]);
    $dispatchedAudit = ItemContentAudit::factory()->create();
    DB::table('item_content_moderation_outbox')->insert([
        'audit_id' => $dispatchedAudit->id,
        'status' => 'dispatched',
        'attempt_count' => 1,
        'next_attempt_at' => now()->subMinutes(20),
        'dispatched_at' => now()->subMinutes(20),
        'processing_started_at' => null,
        'created_at' => now()->subMinutes(20),
        'updated_at' => now()->subMinutes(20),
    ]);

    Artisan::call('item-content-audits:monitor');

    expect(Artisan::output())->toContain('Pending scans older than threshold');
    $this->assertDatabaseCount('security_alerts', 0);
    Notification::assertNothingSent();
});

it('does not create a staff alert when moderation monitoring finds no issues', function () {
    Notification::fake();

    Artisan::call('item-content-audits:monitor');

    $this->assertDatabaseCount('security_alerts', 0);
    Notification::assertNothingSent();
});
