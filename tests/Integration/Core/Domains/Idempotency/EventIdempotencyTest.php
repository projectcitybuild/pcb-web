<?php

use App\Core\Domains\Idempotency\Data\EventOutcome;
use App\Core\Domains\Idempotency\EventIdempotency;
use App\Core\Domains\Idempotency\Exceptions\EventNotReadyException;
use App\Core\Domains\Idempotency\Exceptions\EventPayloadMismatchException;
use App\Models\Server;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Runs execute() for the 'test' provider with a counting operation.
 *
 * @param  array<string, mixed>  $payload
 */
function executeTestEvent(
    int &$runs,
    array $payload = ['amount' => 100],
    string $eventId = 'evt_1',
    ?EventOutcome $result = null,
    string $provider = 'test',
    string $scope = 'scope_a',
    string $eventType = 'thing.happened',
): EventOutcome {
    return app(EventIdempotency::class)->execute(
        provider: $provider,
        scope: $scope,
        eventType: $eventType,
        eventId: $eventId,
        payload: $payload,
        operation: function () use (&$runs, $result): EventOutcome {
            $runs++;

            return $result ?? new EventOutcome(body: ['run' => $runs], status: 201);
        },
    );
}

/**
 * @param  array<string, mixed>  $payload
 */
function reserveTestEvent(
    array $payload = ['amount' => 100],
    string $eventId = 'evt_1',
    ?array $processingPayload = null,
): ?EventOutcome {
    return app(EventIdempotency::class)->reserve(
        provider: 'test',
        scope: 'scope_a',
        eventType: 'thing.happened',
        eventId: $eventId,
        payload: $payload,
        processingPayload: $processingPayload,
    );
}

/**
 * @param  array<string, mixed>  $payload
 */
function executeReservedTestEvent(int &$runs, array $payload = ['amount' => 100], string $eventId = 'evt_1'): EventOutcome
{
    return app(EventIdempotency::class)->executeReserved(
        provider: 'test',
        scope: 'scope_a',
        eventType: 'thing.happened',
        eventId: $eventId,
        payload: $payload,
        operation: function () use (&$runs): EventOutcome {
            $runs++;

            return new EventOutcome(body: ['run' => $runs], status: 200);
        },
    );
}

function testReceipt(string $eventId = 'evt_1'): object
{
    return DB::table('event_receipts')
        ->where('provider', 'test')
        ->where('event_id', $eventId)
        ->sole();
}

describe('execute', function () {
    it('runs the operation once and stores its result on first delivery', function () {
        $runs = 0;

        $outcome = executeTestEvent($runs);

        expect($runs)->toBe(1);
        expect($outcome)->toEqual(new EventOutcome(body: ['run' => 1], status: 201));
        $receipt = testReceipt();
        expect($receipt->response_body)->toBe('{"run":1}');
        expect($receipt->response_status)->toBe(201);
        expect($receipt->processing_payload)->toBeNull();
        expect($receipt->payload_hash)->toHaveLength(64);
    });

    it('replays the stored result without running the operation again', function () {
        $runs = 0;
        executeTestEvent($runs);

        $outcome = executeTestEvent($runs);

        expect($runs)->toBe(1);
        expect($outcome)->toEqual(new EventOutcome(body: ['run' => 1], status: 201, replayed: true));
        $this->assertDatabaseCount('event_receipts', 1);
    });

    it('stores a response body containing slashes and unicode losslessly', function () {
        $runs = 0;
        $body = ['url' => 'https://example.com/a/b', 'name' => 'Zoë'];
        executeTestEvent($runs, result: new EventOutcome(body: $body, status: 200));

        $outcome = executeTestEvent($runs);

        expect($outcome->body)->toBe($body);
    });

    it('treats payloads whose keys are in a different order as the same event', function () {
        $runs = 0;
        executeTestEvent($runs, payload: ['a' => 1, 'b' => ['x' => 1, 'y' => 2]]);

        $outcome = executeTestEvent($runs, payload: ['b' => ['y' => 2, 'x' => 1], 'a' => 1]);

        expect($runs)->toBe(1);
        expect($outcome->replayed)->toBeTrue();
    });

    it('treats list payloads in a different order as a different payload', function () {
        $runs = 0;
        executeTestEvent($runs, payload: ['items' => ['first', 'second']]);

        expect(fn () => executeTestEvent($runs, payload: ['items' => ['second', 'first']]))
            ->toThrow(EventPayloadMismatchException::class);
        expect($runs)->toBe(1);
    });

    it('distinguishes payload values that differ only in type', function () {
        $runs = 0;
        executeTestEvent($runs, payload: ['amount' => 100]);

        expect(fn () => executeTestEvent($runs, payload: ['amount' => '100']))
            ->toThrow(EventPayloadMismatchException::class);
    });

    it('rejects a reused event ID with a different payload and logs a warning', function () {
        Log::spy();
        $runs = 0;
        executeTestEvent($runs, payload: ['amount' => 100]);
        $receiptBefore = testReceipt();

        expect(fn () => executeTestEvent($runs, payload: ['amount' => 999]))
            ->toThrow(EventPayloadMismatchException::class, 'The event ID was already used with a different payload.');

        expect($runs)->toBe(1);
        expect(testReceipt())->toEqual($receiptBefore);
        Log::shouldHaveReceived('warning')->once()->with('Event ID was reused with a different payload', [
            'provider' => 'test',
            'scope' => 'scope_a',
            'event_type' => 'thing.happened',
            'event_id' => 'evt_1',
        ]);
    });

    it('throws not ready without running the operation while a reservation is unprocessed', function () {
        reserveTestEvent();
        $runs = 0;

        expect(fn () => executeTestEvent($runs))
            ->toThrow(EventNotReadyException::class, 'The original event result is not available yet.');

        expect($runs)->toBe(0);
        expect(testReceipt()->response_body)->toBeNull();
    });

    it('rolls back the receipt when the operation fails so the event can be retried', function () {
        $attempts = 0;
        $failingOperation = function () use (&$attempts): EventOutcome {
            $attempts++;
            throw new RuntimeException('downstream failure');
        };

        expect(fn () => app(EventIdempotency::class)->execute('test', 'scope_a', 'thing.happened', 'evt_1', ['amount' => 100], $failingOperation))
            ->toThrow(RuntimeException::class, 'downstream failure');
        $this->assertDatabaseCount('event_receipts', 0);

        $runs = 0;
        $outcome = executeTestEvent($runs);

        expect($attempts)->toBe(1);
        expect($runs)->toBe(1);
        expect($outcome->replayed)->toBeFalse();
    });

    it('rolls back database writes made by a failed operation', function () {
        $server = Server::factory()->create(['name' => 'Original']);

        expect(fn () => app(EventIdempotency::class)->execute('test', 'scope_a', 'thing.happened', 'evt_1', [], function () use ($server): EventOutcome {
            $server->update(['name' => 'Changed']);
            throw new RuntimeException('failed after writing');
        }))->toThrow(RuntimeException::class);

        expect($server->refresh()->name)->toBe('Original');
    });

    it('treats an event as new when any part of its identity differs', function (array $identity) {
        $runs = 0;
        executeTestEvent($runs);

        $outcome = executeTestEvent($runs, ...$identity);

        expect($runs)->toBe(2);
        expect($outcome->replayed)->toBeFalse();
        $this->assertDatabaseCount('event_receipts', 2);
    })->with([
        'different provider' => [['provider' => 'other']],
        'different scope' => [['scope' => 'scope_b']],
        'different event type' => [['eventType' => 'thing.changed']],
        'different event ID' => [['eventId' => 'evt_2']],
    ]);

    it('links server receipts to the server and leaves other providers unlinked', function () {
        $server = Server::factory()->create();
        $runs = 0;

        executeTestEvent($runs, provider: 'server', scope: (string) $server->getKey());
        executeTestEvent($runs, provider: 'stripe', scope: 'platform');

        $this->assertDatabaseHas('event_receipts', ['provider' => 'server', 'server_id' => $server->getKey()]);
        $this->assertDatabaseHas('event_receipts', ['provider' => 'stripe', 'server_id' => null]);
    });

    it('deletes server receipts with their server', function () {
        $server = Server::factory()->create();
        $runs = 0;
        executeTestEvent($runs, provider: 'server', scope: (string) $server->getKey());

        $server->delete();

        $this->assertDatabaseCount('event_receipts', 0);
    });
});

describe('reserve', function () {
    it('creates an unprocessed reservation on first delivery', function () {
        $outcome = reserveTestEvent(payload: ['url' => 'https://example.com/a']);

        expect($outcome)->toBeNull();
        $receipt = testReceipt();
        expect($receipt->processing_payload)->toBe('{"url":"https://example.com/a"}');
        expect($receipt->response_body)->toBeNull();
        expect($receipt->response_status)->toBeNull();
    });

    it('stores a separate processing payload while matching on the original payload', function () {
        reserveTestEvent(payload: ['content' => 'secret'], processingPayload: ['audit_id' => 5]);

        $outcome = reserveTestEvent(payload: ['content' => 'secret'], processingPayload: ['audit_id' => 6]);

        expect(testReceipt()->processing_payload)->toBe('{"audit_id":5}');
        expect($outcome)->toEqual(new EventOutcome(body: null, status: null, processing: true));
    });

    it('reports a repeated delivery as processing while the reservation is unprocessed', function () {
        reserveTestEvent();

        $outcome = reserveTestEvent();

        expect($outcome)->toEqual(new EventOutcome(body: null, status: null, processing: true));
        $this->assertDatabaseCount('event_receipts', 1);
    });

    it('replays the stored result once the reservation has been processed', function () {
        reserveTestEvent();
        $runs = 0;
        executeReservedTestEvent($runs);

        $outcome = reserveTestEvent();

        expect($outcome)->toEqual(new EventOutcome(body: ['run' => 1], status: 200, replayed: true));
    });

    it('rejects a reused event ID with a different payload', function () {
        reserveTestEvent(payload: ['amount' => 100]);

        expect(fn () => reserveTestEvent(payload: ['amount' => 999]))
            ->toThrow(EventPayloadMismatchException::class);
    });

    it('rejects a reused event ID with a different payload after the event was executed', function () {
        $runs = 0;
        executeTestEvent($runs, payload: ['amount' => 100]);

        expect(fn () => reserveTestEvent(payload: ['amount' => 999]))
            ->toThrow(EventPayloadMismatchException::class);
    });
});

describe('executeReserved', function () {
    it('processes a reservation and clears its processing payload', function () {
        reserveTestEvent();
        $runs = 0;

        $outcome = executeReservedTestEvent($runs);

        expect($runs)->toBe(1);
        expect($outcome)->toEqual(new EventOutcome(body: ['run' => 1], status: 200));
        $receipt = testReceipt();
        expect($receipt->processing_payload)->toBeNull();
        expect($receipt->response_body)->toBe('{"run":1}');
        expect($receipt->response_status)->toBe(200);
    });

    it('replays a processed reservation without running the operation again', function () {
        reserveTestEvent();
        $runs = 0;
        executeReservedTestEvent($runs);

        $outcome = executeReservedTestEvent($runs);

        expect($runs)->toBe(1);
        expect($outcome)->toEqual(new EventOutcome(body: ['run' => 1], status: 200, replayed: true));
    });

    it('records and processes an event that was never reserved', function () {
        $runs = 0;

        $outcome = executeReservedTestEvent($runs);

        expect($runs)->toBe(1);
        expect($outcome->replayed)->toBeFalse();
        expect(testReceipt()->response_body)->toBe('{"run":1}');
    });

    it('rejects processing a reservation with a different payload', function () {
        reserveTestEvent(payload: ['amount' => 100]);
        $runs = 0;

        expect(fn () => executeReservedTestEvent($runs, payload: ['amount' => 999]))
            ->toThrow(EventPayloadMismatchException::class);

        expect($runs)->toBe(0);
        expect(testReceipt()->response_body)->toBeNull();
    });

    it('keeps the reservation recoverable when processing fails', function () {
        reserveTestEvent();

        expect(fn () => app(EventIdempotency::class)->executeReserved('test', 'scope_a', 'thing.happened', 'evt_1', ['amount' => 100], function (): EventOutcome {
            throw new RuntimeException('worker crashed');
        }))->toThrow(RuntimeException::class, 'worker crashed');

        $receipt = testReceipt();
        expect($receipt->processing_payload)->toBe('{"amount":100}');
        expect($receipt->response_body)->toBeNull();

        $runs = 0;
        executeReservedTestEvent($runs);
        expect($runs)->toBe(1);
    });
});

describe('recoverStaleReservations', function () {
    it('processes reservations that have been idle for at least five minutes', function () {
        $this->travelTo('2026-01-01 12:00:00');
        reserveTestEvent(eventId: 'evt_stale', payload: ['n' => 1]);
        $this->travelTo('2026-01-01 12:04:00');
        reserveTestEvent(eventId: 'evt_fresh', payload: ['n' => 2]);
        $this->travelTo('2026-01-01 12:05:00');

        $processed = [];
        $recovered = app(EventIdempotency::class)->recoverStaleReservations('test', 'thing.happened', function (object $receipt) use (&$processed) {
            $processed[] = [$receipt->event_id, $receipt->processing_payload];
        });

        expect($recovered)->toBe(1);
        expect($processed)->toBe([['evt_stale', '{"n":1}']]);
    });

    it('refreshes the claimed reservation so it is not recovered again immediately', function () {
        $this->travelTo('2026-01-01 12:00:00');
        reserveTestEvent();
        $this->travelTo('2026-01-01 12:10:00');
        $idempotency = app(EventIdempotency::class);

        $first = $idempotency->recoverStaleReservations('test', 'thing.happened', fn () => null);
        $claimedAt = testReceipt()->updated_at;
        $second = $idempotency->recoverStaleReservations('test', 'thing.happened', fn () => null);
        $this->travelTo('2026-01-01 12:15:00');
        $third = $idempotency->recoverStaleReservations('test', 'thing.happened', fn () => null);

        expect($claimedAt)->toBe('2026-01-01 12:10:00');
        expect([$first, $second, $third])->toBe([1, 0, 1]);
    });

    it('stops recovering a reservation after its attempt limit and logs the final attempt', function () {
        Log::spy();
        $this->travelTo('2026-01-01 12:00:00');
        reserveTestEvent();
        $idempotency = app(EventIdempotency::class);

        $recoveries = [];
        foreach (range(1, EventIdempotency::MAX_RECOVERY_ATTEMPTS + 1) as $attempt) {
            $this->travel(5)->minutes();
            $recoveries[] = $idempotency->recoverStaleReservations('test', 'thing.happened', fn () => null);
        }

        expect($recoveries)->toBe([...array_fill(0, EventIdempotency::MAX_RECOVERY_ATTEMPTS, 1), 0]);
        expect(testReceipt()->recovery_attempts)->toBe(EventIdempotency::MAX_RECOVERY_ATTEMPTS);
        Log::shouldHaveReceived('error')
            ->with('A reserved event reached its recovery limit and will not be recovered again.', Mockery::on(
                fn (array $context) => $context['event_id'] === 'evt_1' && $context['recovery_attempts'] === EventIdempotency::MAX_RECOVERY_ATTEMPTS,
            ))
            ->once();
    });

    it('ignores processed events, executed events, and other providers or event types', function () {
        $this->travelTo('2026-01-01 12:00:00');
        reserveTestEvent(eventId: 'evt_processed');
        $runs = 0;
        executeReservedTestEvent($runs, eventId: 'evt_processed');
        executeTestEvent($runs, eventId: 'evt_executed');
        app(EventIdempotency::class)->reserve('other', 'scope_a', 'thing.happened', 'evt_other_provider', []);
        app(EventIdempotency::class)->reserve('test', 'scope_a', 'other.type', 'evt_other_type', []);
        $this->travelTo('2026-01-01 13:00:00');

        $processed = 0;
        $recovered = app(EventIdempotency::class)->recoverStaleReservations('test', 'thing.happened', function () use (&$processed) {
            $processed++;
        });

        expect($recovered)->toBe(0);
        expect($processed)->toBe(0);
    });

    it('recovers the oldest reservations first in batches of 100', function () {
        $this->travelTo('2026-01-01 12:00:00');
        foreach (range(1, 101) as $number) {
            $this->travel(1)->seconds();
            reserveTestEvent(eventId: sprintf('evt_%03d', $number), payload: ['n' => $number]);
        }
        $this->travelTo('2026-01-01 13:00:00');

        $processed = [];
        $recovered = app(EventIdempotency::class)->recoverStaleReservations('test', 'thing.happened', function (object $receipt) use (&$processed) {
            $processed[] = $receipt->event_id;
        });

        expect($recovered)->toBe(100);
        expect($processed[0])->toBe('evt_001');
        expect($processed[99])->toBe('evt_100');
        expect($processed)->not->toContain('evt_101');
    });

    it('skips a reservation claimed by another worker after it was selected', function () {
        $this->travelTo('2026-01-01 12:00:00');
        reserveTestEvent(eventId: 'evt_1', payload: ['n' => 1]);
        $this->travel(1)->seconds();
        reserveTestEvent(eventId: 'evt_2', payload: ['n' => 2]);
        $this->travelTo('2026-01-01 13:00:00');

        $processed = [];
        $recovered = app(EventIdempotency::class)->recoverStaleReservations('test', 'thing.happened', function (object $receipt) use (&$processed) {
            $processed[] = $receipt->event_id;
            // Another worker claims evt_2 while this worker is processing evt_1.
            DB::table('event_receipts')->where('event_id', 'evt_2')->update(['updated_at' => '2026-01-01 12:59:59']);
        });

        expect($recovered)->toBe(1);
        expect($processed)->toBe(['evt_1']);
    });

    it('skips a reservation that was processed after it was selected', function () {
        $this->travelTo('2026-01-01 12:00:00');
        reserveTestEvent(eventId: 'evt_1', payload: ['n' => 1]);
        $this->travel(1)->seconds();
        reserveTestEvent(eventId: 'evt_2', payload: ['n' => 2]);
        $this->travelTo('2026-01-01 13:00:00');

        $processed = [];
        $recovered = app(EventIdempotency::class)->recoverStaleReservations('test', 'thing.happened', function (object $receipt) use (&$processed) {
            $processed[] = $receipt->event_id;
            // The original worker finishes evt_2 without touching updated_at.
            DB::table('event_receipts')->where('event_id', 'evt_2')->update([
                'response_body' => '{}',
                'response_status' => 200,
                'updated_at' => '2026-01-01 12:00:01',
            ]);
        });

        expect($recovered)->toBe(1);
        expect($processed)->toBe(['evt_1']);
    });
});

describe('pruneCompleted', function () {
    it('replays a completed event until its retention period has passed', function () {
        $this->travelTo('2026-01-01 12:00:00');
        $runs = 0;
        executeTestEvent($runs);

        $this->travelTo(now()->addDays(EventIdempotency::RETENTION_DAYS)->subSecond());
        app(EventIdempotency::class)->pruneCompleted();
        expect(executeTestEvent($runs)->replayed)->toBeTrue();

        $this->travel(1)->seconds();
        app(EventIdempotency::class)->pruneCompleted();
        $this->assertDatabaseCount('event_receipts', 0);
    });

    it('keeps an event that was never processed, however old it is', function () {
        $this->travelTo('2026-01-01 12:00:00');
        reserveTestEvent(eventId: 'evt_unprocessed');
        reserveTestEvent(eventId: 'evt_processed');
        $runs = 0;
        executeReservedTestEvent($runs, eventId: 'evt_processed');
        $this->travel(5)->years();

        app(EventIdempotency::class)->pruneCompleted();

        expect(DB::table('event_receipts')->pluck('event_id')->all())->toBe(['evt_unprocessed']);
    });

    it('deletes more receipts than fit in one batch, for every event type', function () {
        $this->travelTo('2026-01-01 12:00:00');
        $receipt = [
            'provider' => 'test',
            'scope' => 'scope_a',
            'payload_hash' => str_repeat('a', 64),
            'response_body' => '{}',
            'response_status' => 200,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        DB::table('event_receipts')->insert([
            ...array_map(fn (int $number): array => [
                ...$receipt,
                'event_type' => 'thing.happened',
                'event_id' => "evt_{$number}",
            ], range(1, 1001)),
            [...$receipt, 'event_type' => 'thing.changed', 'event_id' => 'evt_1'],
        ]);
        $this->travel(1)->years();

        app(EventIdempotency::class)->pruneCompleted();

        $this->assertDatabaseCount('event_receipts', 0);
    });
});
