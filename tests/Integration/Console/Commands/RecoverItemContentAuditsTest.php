<?php

use App\Domains\MinecraftItemContentModeration\Jobs\ScanItemContentAuditJob;
use Illuminate\Support\Facades\Queue;
use Tests\Support\ItemContentModeration;

it('requeues and dispatches pending scans without requeueing failed scans', function () {
    $this->travelTo('2026-12-08 14:00:00');
    Queue::fake([ScanItemContentAuditJob::class]);
    $pendingAudit = ItemContentModeration::auditWithOutbox(['attempt_count' => 1, 'next_attempt_at' => now()->addHour()]);
    $failedAudit = ItemContentModeration::auditWithOutbox(['status' => 'failed', 'attempt_count' => 3]);

    $this->artisan('item-content-audits:recover')
        ->expectsTable(['Recovered stuck', 'Pending requeued', 'Failed requeued', 'Dispatched'], [[0, 1, 0, 1]])
        ->assertSuccessful();

    expect(ItemContentModeration::outbox($pendingAudit->id))
        ->status->toBe('dispatched')
        ->attempt_count->toBe(2);
    expect(ItemContentModeration::outbox($failedAudit->id))
        ->status->toBe('failed')
        ->attempt_count->toBe(3);
    Queue::assertPushed(ScanItemContentAuditJob::class, fn (ScanItemContentAuditJob $job): bool => $job->auditId === $pendingAudit->id);
});

it('requeues failed scans with a fresh attempt count when the failed option is supplied', function () {
    $this->travelTo('2026-12-08 14:00:00');
    Queue::fake([ScanItemContentAuditJob::class]);
    $failedAudit = ItemContentModeration::auditWithOutbox(['status' => 'failed', 'attempt_count' => 3]);

    $this->artisan('item-content-audits:recover', ['--failed' => true])
        ->expectsTable(['Recovered stuck', 'Pending requeued', 'Failed requeued', 'Dispatched'], [[0, 0, 1, 1]])
        ->assertSuccessful();

    expect(ItemContentModeration::outbox($failedAudit->id))
        ->status->toBe('dispatched')
        ->attempt_count->toBe(1);
    Queue::assertPushed(ScanItemContentAuditJob::class, fn (ScanItemContentAuditJob $job): bool => $job->auditId === $failedAudit->id);
});
