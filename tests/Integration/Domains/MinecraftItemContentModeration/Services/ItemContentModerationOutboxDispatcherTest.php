<?php

use App\Domains\MinecraftItemContentModeration\Jobs\ScanItemContentAuditJob;
use App\Domains\MinecraftItemContentModeration\Services\ItemContentModerationOutboxDispatcher;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Tests\Support\ItemContentModeration;

function outboxDispatcher(): ItemContentModerationOutboxDispatcher
{
    return app(ItemContentModerationOutboxDispatcher::class);
}

describe('dispatchDue', function () {
    it('claims a due entry with a new attempt token and dispatches its scan', function () {
        $this->travelTo('2026-12-08 14:00:00');
        Queue::fake([ScanItemContentAuditJob::class]);
        $audit = ItemContentModeration::auditWithOutbox(['attempt_count' => 2, 'last_error' => 'HTTP 500']);
        DB::table('minecraft_item_content_audits')->where('id', $audit->id)->update(['moderation_status' => 'failed']);

        $dispatched = outboxDispatcher()->dispatchDue();

        expect($dispatched)->toBe(1);
        $outbox = ItemContentModeration::outbox($audit->id);
        expect($outbox->status)->toBe('dispatched')
            ->and($outbox->attempt_count)->toBe(3)
            ->and($outbox->dispatched_at)->toBe('2026-12-08 14:00:00.000000')
            ->and($outbox->attempt_token)->toBeUuid();
        $this->assertDatabaseHas('minecraft_item_content_audits', ['id' => $audit->id, 'moderation_status' => 'pending']);
        Queue::assertPushed(
            ScanItemContentAuditJob::class,
            fn (ScanItemContentAuditJob $job): bool => $job->auditId === $audit->id
                && $job->attemptToken === $outbox->attempt_token,
        );
    });

    it('dispatches an entry only once its next attempt time has arrived', function (int $secondsUntilDue, int $expectedDispatches) {
        $this->travelTo('2026-12-08 14:00:00');
        Queue::fake([ScanItemContentAuditJob::class]);
        $audit = ItemContentModeration::auditWithOutbox(['next_attempt_at' => now()->addSeconds($secondsUntilDue)]);

        $dispatched = outboxDispatcher()->dispatchDue();

        expect($dispatched)->toBe($expectedDispatches);
        Queue::assertPushed(ScanItemContentAuditJob::class, $expectedDispatches);
        expect(ItemContentModeration::outbox($audit->id)->status)
            ->toBe($expectedDispatches === 1 ? 'dispatched' : 'pending');
    })->with([
        'overdue' => [-1, 1],
        'due now' => [0, 1],
        'due in one second' => [1, 0],
    ]);

    it('does not dispatch entries that are not pending', function (string $status) {
        $this->travelTo('2026-12-08 14:00:00');
        Queue::fake([ScanItemContentAuditJob::class]);
        $audit = ItemContentModeration::auditWithOutbox([
            'status' => $status,
            'attempt_count' => 1,
            'attempt_token' => '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d',
            'dispatched_at' => now(),
        ]);

        $dispatched = outboxDispatcher()->dispatchDue();

        expect($dispatched)->toBe(0)
            ->and(ItemContentModeration::outbox($audit->id)->status)->toBe($status);
        Queue::assertNothingPushed();
    })->with(['dispatching', 'dispatched', 'processing', 'completed', 'failed']);

    it('dispatches at most the configured batch size, earliest due first', function () {
        $this->travelTo('2026-12-08 14:00:00');
        config(['item_content_moderation.outbox.batch_size' => 2]);
        Queue::fake([ScanItemContentAuditJob::class]);
        $latest = ItemContentModeration::auditWithOutbox(['next_attempt_at' => now()->subMinute()]);
        $earliest = ItemContentModeration::auditWithOutbox(['next_attempt_at' => now()->subMinutes(3)]);
        $middle = ItemContentModeration::auditWithOutbox(['next_attempt_at' => now()->subMinutes(2)]);

        $dispatched = outboxDispatcher()->dispatchDue();

        expect($dispatched)->toBe(2)
            ->and(ItemContentModeration::outbox($earliest->id)->status)->toBe('dispatched')
            ->and(ItemContentModeration::outbox($middle->id)->status)->toBe('dispatched')
            ->and(ItemContentModeration::outbox($latest->id)->status)->toBe('pending');
    });

    it('skips an entry that another dispatcher claims after it was selected', function () {
        $this->travelTo('2026-12-08 14:00:00');
        Queue::fake([ScanItemContentAuditJob::class]);
        $audit = ItemContentModeration::auditWithOutbox();
        $claimedElsewhere = false;
        DB::listen(function (QueryExecuted $query) use ($audit, &$claimedElsewhere): void {
            if ($claimedElsewhere || ! str_contains($query->sql, 'select `audit_id` from `minecraft_item_content_moderation_outbox`')) {
                return;
            }
            $claimedElsewhere = true;
            DB::table('minecraft_item_content_moderation_outbox')->where('audit_id', $audit->id)->update([
                'status' => 'dispatching',
                'attempt_count' => 1,
                'attempt_token' => '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d',
                'dispatched_at' => now(),
            ]);
        });

        $dispatched = outboxDispatcher()->dispatchDue();

        expect($claimedElsewhere)->toBeTrue()
            ->and($dispatched)->toBe(0);
        Queue::assertNothingPushed();
        $outbox = ItemContentModeration::outbox($audit->id);
        expect($outbox->attempt_count)->toBe(1)
            ->and($outbox->attempt_token)->toBe('5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d');
    });

    it('schedules a retry with exponential backoff when the queue rejects the dispatch', function (
        int $previousAttempts,
        string $expectedNextAttemptAt,
    ) {
        $this->travelTo('2026-12-08 14:00:00');
        Log::spy();
        Bus::shouldReceive('dispatch')->once()->andThrow(new RuntimeException('queue unavailable'));
        $audit = ItemContentModeration::auditWithOutbox(['attempt_count' => $previousAttempts]);

        $dispatched = outboxDispatcher()->dispatchDue();

        expect($dispatched)->toBe(0);
        $outbox = ItemContentModeration::outbox($audit->id);
        expect($outbox->status)->toBe('pending')
            ->and($outbox->attempt_count)->toBe($previousAttempts + 1)
            ->and($outbox->attempt_token)->toBeNull()
            ->and($outbox->next_attempt_at)->toBe($expectedNextAttemptAt)
            ->and($outbox->last_error)->toBe('Queue dispatch failed: RuntimeException');
        $this->assertDatabaseHas('minecraft_item_content_audits', ['id' => $audit->id, 'moderation_status' => 'pending']);
        $this->assertDatabaseHas('minecraft_item_content_versions', ['id' => $audit->content_version_id, 'scan_status' => 'pending']);
        Log::shouldHaveReceived('warning')->with('Item content moderation will be retried.', [
            'audit_id' => $audit->id,
            'attempt_count' => $previousAttempts + 1,
            'status' => 'pending',
            'error' => 'Queue dispatch failed: RuntimeException',
        ])->once();
    })->with([
        'first attempt waits the base delay' => [0, '2026-12-08 14:00:05.000000'],
        'third attempt doubles twice' => [2, '2026-12-08 14:00:20.000000'],
        'ninth attempt is capped at the maximum delay' => [8, '2026-12-08 14:15:00.000000'],
    ]);

    it('fails the entry when a queue rejection exhausts its attempts', function () {
        $this->travelTo('2026-12-08 14:00:00');
        config(['item_content_moderation.outbox.max_attempts' => 3]);
        Bus::shouldReceive('dispatch')->once()->andThrow(new RuntimeException('queue unavailable'));
        $audit = ItemContentModeration::auditWithOutbox(['attempt_count' => 2]);

        outboxDispatcher()->dispatchDue();

        $outbox = ItemContentModeration::outbox($audit->id);
        expect($outbox->status)->toBe('failed')
            ->and($outbox->attempt_count)->toBe(3);
        $this->assertDatabaseHas('minecraft_item_content_audits', ['id' => $audit->id, 'moderation_status' => 'failed']);
        $this->assertDatabaseHas('minecraft_item_content_versions', ['id' => $audit->content_version_id, 'scan_status' => 'failed']);
    });

    it('keeps a completed scan result when a later dispatch fails', function () {
        $this->travelTo('2026-12-08 14:00:00');
        Bus::shouldReceive('dispatch')->once()->andThrow(new RuntimeException('queue unavailable'));
        $audit = ItemContentModeration::auditWithOutbox(version: ['scan_status' => 'clean']);

        outboxDispatcher()->dispatchDue();

        $this->assertDatabaseHas('minecraft_item_content_versions', ['id' => $audit->content_version_id, 'scan_status' => 'clean']);
    });
});

describe('recoverStuck', function () {
    it('returns an expired dispatch lease to pending', function (int $leaseAgeSeconds, string $expectedStatus) {
        $this->travelTo('2026-12-08 14:00:00');
        $audit = ItemContentModeration::auditWithOutbox([
            'status' => 'dispatching',
            'attempt_count' => 1,
            'attempt_token' => '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d',
            'dispatched_at' => now()->subSeconds($leaseAgeSeconds),
            'next_attempt_at' => now()->subHour(),
        ]);

        $recovered = outboxDispatcher()->recoverStuck();

        $outbox = ItemContentModeration::outbox($audit->id);
        expect($recovered)->toBe($expectedStatus === 'pending' ? 1 : 0)
            ->and($outbox->status)->toBe($expectedStatus)
            ->and($outbox->attempt_count)->toBe(1);
        if ($expectedStatus === 'pending') {
            expect($outbox->attempt_token)->toBeNull()
                ->and($outbox->next_attempt_at)->toBe('2026-12-08 14:00:00.000000')
                ->and($outbox->last_error)->toBe('Recovered a scan dispatch that did not finish enqueueing.');
        }
    })->with([
        'just under fifteen minutes old' => [899, 'dispatching'],
        'exactly fifteen minutes old' => [900, 'pending'],
    ]);

    it('returns an abandoned worker claim to pending', function (int $claimAgeSeconds, string $expectedStatus) {
        $this->travelTo('2026-12-08 14:00:00');
        $audit = ItemContentModeration::auditWithOutbox([
            'status' => 'processing',
            'attempt_count' => 1,
            'attempt_token' => '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d',
            'dispatched_at' => now()->subHour(),
            'processing_started_at' => now()->subSeconds($claimAgeSeconds),
        ]);

        $recovered = outboxDispatcher()->recoverStuck();

        $outbox = ItemContentModeration::outbox($audit->id);
        expect($recovered)->toBe($expectedStatus === 'pending' ? 1 : 0)
            ->and($outbox->status)->toBe($expectedStatus);
        if ($expectedStatus === 'pending') {
            expect($outbox->attempt_token)->toBeNull()
                ->and($outbox->processing_started_at)->toBeNull()
                ->and($outbox->last_error)->toBe('Recovered a scan job that stopped while processing.');
        }
    })->with([
        'just under fifteen minutes old' => [899, 'processing'],
        'exactly fifteen minutes old' => [900, 'pending'],
    ]);

    it('honours a configured stuck threshold', function () {
        $this->travelTo('2026-12-08 14:00:00');
        config(['item_content_moderation.outbox.stuck_after_minutes' => 30]);
        $audit = ItemContentModeration::auditWithOutbox([
            'status' => 'processing',
            'attempt_count' => 1,
            'attempt_token' => '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d',
            'processing_started_at' => now()->subMinutes(20),
        ]);

        expect(outboxDispatcher()->recoverStuck())->toBe(0)
            ->and(ItemContentModeration::outbox($audit->id)->status)->toBe('processing');
    });

    it('never recovers a dispatched entry that is waiting in the queue', function () {
        $this->travelTo('2026-12-08 14:00:00');
        config(['item_content_moderation.outbox.max_attempts' => 1]);
        $audit = ItemContentModeration::auditWithOutbox([
            'status' => 'dispatched',
            'attempt_count' => 1,
            'attempt_token' => '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d',
            'dispatched_at' => now()->subDays(2),
        ]);

        $recovered = outboxDispatcher()->recoverStuck();

        expect($recovered)->toBe(0)
            ->and(ItemContentModeration::outbox($audit->id)->status)->toBe('dispatched');
        $this->assertDatabaseHas('minecraft_item_content_audits', ['id' => $audit->id, 'moderation_status' => 'pending']);
    });

    it('fails a stuck entry that has used all of its attempts', function () {
        $this->travelTo('2026-12-08 14:00:00');
        config(['item_content_moderation.outbox.max_attempts' => 2]);
        $audit = ItemContentModeration::auditWithOutbox([
            'status' => 'processing',
            'attempt_count' => 2,
            'attempt_token' => '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d',
            'processing_started_at' => now()->subMinutes(20),
        ]);

        $recovered = outboxDispatcher()->recoverStuck();

        expect($recovered)->toBe(1)
            ->and(ItemContentModeration::outbox($audit->id)->status)->toBe('failed');
        $this->assertDatabaseHas('minecraft_item_content_audits', ['id' => $audit->id, 'moderation_status' => 'failed']);
    });

    it('does not recover an entry whose attempt changed after it was selected', function () {
        $this->travelTo('2026-12-08 14:00:00');
        $audit = ItemContentModeration::auditWithOutbox([
            'status' => 'processing',
            'attempt_count' => 1,
            'attempt_token' => '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d',
            'processing_started_at' => now()->subMinutes(20),
        ]);
        $completedElsewhere = false;
        DB::listen(function (QueryExecuted $query) use ($audit, &$completedElsewhere): void {
            if ($completedElsewhere || ! str_starts_with($query->sql, 'select `audit_id`, `status`, `attempt_count`, `attempt_token`')) {
                return;
            }
            $completedElsewhere = true;
            DB::table('minecraft_item_content_moderation_outbox')->where('audit_id', $audit->id)->update([
                'status' => 'completed',
                'attempt_token' => null,
                'processing_started_at' => null,
            ]);
        });

        $recovered = outboxDispatcher()->recoverStuck();

        expect($completedElsewhere)->toBeTrue()
            ->and($recovered)->toBe(0)
            ->and(ItemContentModeration::outbox($audit->id)->status)->toBe('completed');
    });
});

describe('requeueing', function () {
    it('makes every pending entry due immediately without touching other entries', function () {
        $this->travelTo('2026-12-08 14:00:00');
        $pending = ItemContentModeration::auditWithOutbox(['attempt_count' => 2, 'next_attempt_at' => now()->addHour()]);
        $alsoPending = ItemContentModeration::auditWithOutbox(['next_attempt_at' => now()->addSecond()]);
        $failed = ItemContentModeration::auditWithOutbox(['status' => 'failed', 'next_attempt_at' => now()->addHour()]);

        $requeued = outboxDispatcher()->requeuePending();

        expect($requeued)->toBe(2);
        expect(ItemContentModeration::outbox($alsoPending->id)->next_attempt_at)->toBe('2026-12-08 14:00:00.000000');
        expect(ItemContentModeration::outbox($pending->id))
            ->next_attempt_at->toBe('2026-12-08 14:00:00.000000')
            ->attempt_count->toBe(2);
        expect(ItemContentModeration::outbox($failed->id))
            ->status->toBe('failed')
            ->next_attempt_at->toBe('2026-12-08 15:00:00.000000');
    });

    it('does not count pending entries that are already due', function () {
        $this->travelTo('2026-12-08 14:00:00');
        ItemContentModeration::auditWithOutbox(['next_attempt_at' => now()->subMinute()]);

        expect(outboxDispatcher()->requeuePending())->toBe(0);
    });

    it('resets failed entries to a fresh pending attempt cycle', function () {
        $this->travelTo('2026-12-08 14:00:00');
        $failed = ItemContentModeration::auditWithOutbox([
            'status' => 'failed',
            'attempt_count' => 10,
            'next_attempt_at' => now()->addHour(),
            'last_error' => 'Moderation failed: HTTP 500',
        ]);
        $completed = ItemContentModeration::auditWithOutbox(['status' => 'completed', 'attempt_count' => 1]);

        $requeued = outboxDispatcher()->requeueFailed();

        expect($requeued)->toBe(1);
        expect(ItemContentModeration::outbox($failed->id))
            ->status->toBe('pending')
            ->attempt_count->toBe(0)
            ->last_error->toBeNull()
            ->next_attempt_at->toBe('2026-12-08 14:00:00.000000');
        expect(ItemContentModeration::outbox($completed->id))
            ->status->toBe('completed')
            ->attempt_count->toBe(1);
    });
});

describe('recordScanFailure', function () {
    it('describes the scan failure in the retry error', function (Throwable $exception, string $expectedError) {
        $this->travelTo('2026-12-08 14:00:00');
        $audit = ItemContentModeration::auditWithOutbox([
            'status' => 'processing',
            'attempt_count' => 1,
            'attempt_token' => '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d',
            'processing_started_at' => now(),
        ]);

        outboxDispatcher()->recordScanFailure($audit->id, '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d', $exception);

        expect(ItemContentModeration::outbox($audit->id))
            ->status->toBe('pending')
            ->last_error->toBe($expectedError)
            ->processing_started_at->toBeNull()
            ->next_attempt_at->toBe('2026-12-08 14:00:05.000000');
    })->with([
        'HTTP error' => fn () => [
            new RequestException(new Response(new Psr7Response(500))),
            'Moderation failed: HTTP 500',
        ],
        'HTTP rate limit' => fn () => [
            new RequestException(new Response(new Psr7Response(429))),
            'Moderation failed: OpenAI HTTP 429 rate limit',
        ],
        'connection failure' => fn () => [
            new ConnectionException('timed out'),
            'Moderation failed: OpenAI timeout or connection failure',
        ],
        'wrapped HTTP error' => fn () => [
            new LogicException('wrapped', previous: new RequestException(new Response(new Psr7Response(503)))),
            'Moderation failed: HTTP 503',
        ],
        'wrapped HTTP rate limit' => fn () => [
            new LogicException('wrapped', previous: new RequestException(new Response(new Psr7Response(429)))),
            'Moderation failed: OpenAI HTTP 429 rate limit',
        ],
        'wrapped connection failure' => fn () => [
            new LogicException('wrapped', previous: new ConnectionException('timed out')),
            'Moderation failed: OpenAI timeout or connection failure',
        ],
        'other exception, without its message' => fn () => [
            new RuntimeException('Sensitive original text'),
            'Moderation failed: RuntimeException',
        ],
    ]);

    it('ignores a failure reported by an attempt that is no longer current', function () {
        $this->travelTo('2026-12-08 14:00:00');
        Log::spy();
        $audit = ItemContentModeration::auditWithOutbox([
            'status' => 'dispatched',
            'attempt_count' => 2,
            'attempt_token' => '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d',
            'dispatched_at' => now(),
        ]);

        outboxDispatcher()->recordScanFailure(
            $audit->id,
            '0b6c3a1d-2e4f-4a5b-8c7d-9e0f1a2b3c4d',
            new RuntimeException('An older attempt failed.'),
        );

        expect(ItemContentModeration::outbox($audit->id))
            ->status->toBe('dispatched')
            ->attempt_count->toBe(2)
            ->attempt_token->toBe('5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d')
            ->last_error->toBeNull();
        $this->assertDatabaseHas('minecraft_item_content_audits', ['id' => $audit->id, 'moderation_status' => 'pending']);
        Log::shouldNotHaveReceived('warning');
    });

    it('ignores a failure for a completed attempt', function () {
        $audit = ItemContentModeration::auditWithOutbox([
            'status' => 'completed',
            'attempt_count' => 1,
            'attempt_token' => '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d',
        ]);

        outboxDispatcher()->recordScanFailure(
            $audit->id,
            '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d',
            new RuntimeException('late failure'),
        );

        expect(ItemContentModeration::outbox($audit->id)->status)->toBe('completed');
    });

    it('rejects a failure for an audit without an outbox entry', function () {
        expect(fn () => outboxDispatcher()->recordScanFailure(
            '0b6c3a1d-2e4f-4a5b-8c7d-9e0f1a2b3c4d',
            '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d',
            new RuntimeException('failure'),
        ))->toThrow(LogicException::class, 'The item content moderation outbox entry is missing.');
    });
});

it('recovers, requeues and dispatches in one pass and reports each count', function () {
    $this->travelTo('2026-12-08 14:00:00');
    Queue::fake([ScanItemContentAuditJob::class]);
    ItemContentModeration::auditWithOutbox([
        'status' => 'processing',
        'attempt_count' => 1,
        'attempt_token' => '5c1a6b2e-7d3f-4a8b-9c0d-1e2f3a4b5c6d',
        'processing_started_at' => now()->subMinutes(20),
    ]);
    ItemContentModeration::auditWithOutbox(['next_attempt_at' => now()->addHour()]);
    ItemContentModeration::auditWithOutbox(['status' => 'failed', 'attempt_count' => 10]);

    $result = outboxDispatcher()->recoverAndDispatch(includeFailed: true);

    expect($result)->toBe([
        'recovered' => 1,
        'pending_requeued' => 1,
        'failed_requeued' => 1,
        'dispatched' => 3,
    ]);
    Queue::assertPushed(ScanItemContentAuditJob::class, 3);
});
