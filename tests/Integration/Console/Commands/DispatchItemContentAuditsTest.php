<?php

use App\Domains\MinecraftItemContentModeration\Jobs\ScanItemContentAuditJob;
use Illuminate\Support\Facades\Queue;
use Tests\Support\ItemContentModeration;

it('dispatches due scans and reports how many were dispatched', function () {
    $this->travelTo('2026-12-08 14:00:00');
    Queue::fake([ScanItemContentAuditJob::class]);
    $dueAudit = ItemContentModeration::auditWithOutbox();
    ItemContentModeration::auditWithOutbox(['next_attempt_at' => now()->addMinute()]);

    $this->artisan('item-content-audits:dispatch')
        ->expectsOutput('Dispatched 1 item content moderation scan(s).')
        ->assertSuccessful();

    Queue::assertPushed(ScanItemContentAuditJob::class, fn (ScanItemContentAuditJob $job): bool => $job->auditId === $dueAudit->id);
    Queue::assertPushed(ScanItemContentAuditJob::class, 1);
});
