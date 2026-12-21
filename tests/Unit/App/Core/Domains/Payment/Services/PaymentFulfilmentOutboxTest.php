<?php

use App\Core\Domains\Payment\Events\PaymentCreated;
use App\Core\Domains\Payment\Services\PaymentFulfilmentOutbox;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

const OUTBOX_TABLE = 'payment_fulfilment_outbox';

/**
 * Replaces every PaymentCreated listener with the given callback, which runs during the outbox's dispatch.
 */
function onPaymentCreatedDispatch(Closure $callback): void
{
    Event::forget(PaymentCreated::class);
    Event::listen(PaymentCreated::class, $callback);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function pendingFulfilment(array $attributes = []): Payment
{
    $payment = Payment::factory()->create();
    app(PaymentFulfilmentOutbox::class)->enqueue($payment);
    if ($attributes !== []) {
        DB::table(OUTBOX_TABLE)->where('payment_id', $payment->id)->update($attributes);
    }

    return $payment;
}

describe('enqueue', function () {
    it('adds a pending fulfilment that is due immediately', function () {
        $this->travelTo('2026-03-01 10:00:00');
        $payment = Payment::factory()->create();

        app(PaymentFulfilmentOutbox::class)->enqueue($payment);

        $this->assertDatabaseHas(OUTBOX_TABLE, [
            'payment_id' => $payment->id,
            'attempt_count' => 0,
            'next_attempt_at' => '2026-03-01 10:00:00',
            'delivered_at' => null,
            'fulfilled_at' => null,
            'last_error' => null,
        ]);
    });

    it('keeps the existing fulfilment when the payment is enqueued again', function () {
        $this->travelTo('2026-03-01 10:00:00');
        $payment = pendingFulfilment([
            'attempt_count' => 3,
            'next_attempt_at' => '2026-03-01 10:05:00',
            'delivered_at' => '2026-03-01 10:01:00',
        ]);

        app(PaymentFulfilmentOutbox::class)->enqueue($payment);

        $this->assertDatabaseCount(OUTBOX_TABLE, 1);
        $this->assertDatabaseHas(OUTBOX_TABLE, [
            'payment_id' => $payment->id,
            'attempt_count' => 3,
            'next_attempt_at' => '2026-03-01 10:05:00',
            'delivered_at' => '2026-03-01 10:01:00',
        ]);
    });
});

describe('dispatch', function () {
    it('dispatches PaymentCreated for a due fulfilment and marks it delivered', function () {
        Event::fake([PaymentCreated::class]);
        $this->travelTo('2026-03-01 10:00:00');
        $payment = pendingFulfilment(['last_error' => 'RuntimeException: earlier failure', 'attempt_count' => 2]);

        $dispatched = app(PaymentFulfilmentOutbox::class)->dispatch($payment->id);

        expect($dispatched)->toBeTrue();
        Event::assertDispatched(PaymentCreated::class, fn (PaymentCreated $event): bool => $event->payment->is($payment));
        $this->assertDatabaseHas(OUTBOX_TABLE, [
            'payment_id' => $payment->id,
            'delivered_at' => '2026-03-01 10:00:00',
            'last_error' => null,
            'attempt_count' => 2,
        ]);
    });

    it('does not dispatch a fulfilment that is not due yet', function () {
        Event::fake([PaymentCreated::class]);
        $this->travelTo('2026-03-01 10:00:00');
        $payment = pendingFulfilment(['next_attempt_at' => '2026-03-01 10:00:01']);

        $dispatched = app(PaymentFulfilmentOutbox::class)->dispatch($payment->id);

        expect($dispatched)->toBeFalse();
        Event::assertNotDispatched(PaymentCreated::class);
        $this->assertDatabaseHas(OUTBOX_TABLE, ['payment_id' => $payment->id, 'delivered_at' => null]);
    });

    it('does not dispatch a fulfilment that was already delivered', function () {
        Event::fake([PaymentCreated::class]);
        $this->travelTo('2026-03-01 10:00:00');
        $payment = pendingFulfilment(['delivered_at' => '2026-03-01 09:00:00']);

        $dispatched = app(PaymentFulfilmentOutbox::class)->dispatch($payment->id);

        expect($dispatched)->toBeFalse();
        Event::assertNotDispatched(PaymentCreated::class);
        $this->assertDatabaseHas(OUTBOX_TABLE, ['payment_id' => $payment->id, 'delivered_at' => '2026-03-01 09:00:00']);
    });

    it('does not dispatch a payment that has no fulfilment', function () {
        Event::fake([PaymentCreated::class]);
        $payment = Payment::factory()->create();

        $dispatched = app(PaymentFulfilmentOutbox::class)->dispatch($payment->id);

        expect($dispatched)->toBeFalse();
        Event::assertNotDispatched(PaymentCreated::class);
    });

    it('leases the fulfilment for five minutes so a concurrent dispatcher skips it', function () {
        $this->travelTo('2026-03-01 10:00:00');
        $payment = pendingFulfilment();
        $outbox = app(PaymentFulfilmentOutbox::class);
        $leaseDuringDispatch = null;
        $concurrentDispatch = null;
        onPaymentCreatedDispatch(function () use ($outbox, $payment, &$leaseDuringDispatch, &$concurrentDispatch) {
            $leaseDuringDispatch = DB::table(OUTBOX_TABLE)->where('payment_id', $payment->id)->value('next_attempt_at');
            $concurrentDispatch = $outbox->dispatch($payment->id);
        });

        $dispatched = $outbox->dispatch($payment->id);

        expect($dispatched)->toBeTrue()
            ->and($concurrentDispatch)->toBeFalse()
            ->and($leaseDuringDispatch)->toStartWith('2026-03-01 10:05:00');
    });

    it('lets another dispatcher retry once an abandoned lease expires', function () {
        Event::fake([PaymentCreated::class]);
        $this->travelTo('2026-03-01 10:00:00');
        // A dispatcher claimed the row and then died before marking it delivered.
        $payment = pendingFulfilment(['next_attempt_at' => '2026-03-01 10:05:00']);
        $outbox = app(PaymentFulfilmentOutbox::class);

        $this->travelTo('2026-03-01 10:04:59');
        $beforeLeaseExpiry = $outbox->dispatch($payment->id);
        $this->travelTo('2026-03-01 10:05:00');
        $atLeaseExpiry = $outbox->dispatch($payment->id);

        expect($beforeLeaseExpiry)->toBeFalse()
            ->and($atLeaseExpiry)->toBeTrue();
        Event::assertDispatchedTimes(PaymentCreated::class, 1);
    });

    it('records a failed dispatch and schedules a retry', function () {
        $this->travelTo('2026-03-01 10:00:00');
        $payment = pendingFulfilment();
        onPaymentCreatedDispatch(fn () => throw new RuntimeException('queue unavailable'));

        $dispatched = app(PaymentFulfilmentOutbox::class)->dispatch($payment->id);

        expect($dispatched)->toBeFalse();
        $this->assertDatabaseHas(OUTBOX_TABLE, [
            'payment_id' => $payment->id,
            'attempt_count' => 1,
            'next_attempt_at' => '2026-03-01 10:00:05',
            'delivered_at' => null,
            'last_error' => 'RuntimeException: queue unavailable',
        ]);
    });

    it('backs off exponentially up to 15 minutes between retries', function (int $previousAttempts, string $nextAttemptAt) {
        $this->travelTo('2026-03-01 10:00:00');
        $payment = pendingFulfilment(['attempt_count' => $previousAttempts]);
        onPaymentCreatedDispatch(fn () => throw new RuntimeException('queue unavailable'));

        app(PaymentFulfilmentOutbox::class)->dispatch($payment->id);

        $this->assertDatabaseHas(OUTBOX_TABLE, [
            'payment_id' => $payment->id,
            'attempt_count' => $previousAttempts + 1,
            'next_attempt_at' => $nextAttemptAt,
        ]);
    })->with([
        'first failure' => [0, '2026-03-01 10:00:05'],
        'second failure' => [1, '2026-03-01 10:00:10'],
        'third failure' => [2, '2026-03-01 10:00:20'],
        'eighth failure' => [7, '2026-03-01 10:10:40'],
        'ninth failure reaches the cap' => [8, '2026-03-01 10:15:00'],
        'tenth failure stays at the cap' => [9, '2026-03-01 10:15:00'],
        'many failures stay at the cap' => [500, '2026-03-01 10:15:00'],
    ]);

    it('truncates a long error to 1000 characters', function () {
        $payment = pendingFulfilment();
        onPaymentCreatedDispatch(fn () => throw new RuntimeException(str_repeat('x', 2000)));

        app(PaymentFulfilmentOutbox::class)->dispatch($payment->id);

        $lastError = DB::table(OUTBOX_TABLE)->where('payment_id', $payment->id)->value('last_error');
        expect($lastError)->toHaveLength(1000)
            ->toStartWith('RuntimeException: xxx');
    });
});

describe('dispatchDue', function () {
    it('dispatches only due, undelivered fulfilments and returns how many were dispatched', function () {
        Event::fake([PaymentCreated::class]);
        $this->travelTo('2026-03-01 10:00:00');
        $due = pendingFulfilment(['next_attempt_at' => '2026-03-01 09:59:59']);
        $dueNow = pendingFulfilment(['next_attempt_at' => '2026-03-01 10:00:00']);
        $notDue = pendingFulfilment(['next_attempt_at' => '2026-03-01 10:00:01']);
        $delivered = pendingFulfilment(['delivered_at' => '2026-03-01 09:30:00']);

        $count = app(PaymentFulfilmentOutbox::class)->dispatchDue();

        expect($count)->toBe(2);
        $dispatchedIds = Event::dispatched(PaymentCreated::class)->map(fn (array $args): int => $args[0]->payment->id)->all();
        expect($dispatchedIds)->toEqualCanonicalizing([$due->id, $dueNow->id]);
        $this->assertDatabaseHas(OUTBOX_TABLE, ['payment_id' => $notDue->id, 'delivered_at' => null]);
        $this->assertDatabaseHas(OUTBOX_TABLE, ['payment_id' => $delivered->id, 'delivered_at' => '2026-03-01 09:30:00']);
    });

    it('does not count a fulfilment whose dispatch failed', function () {
        $this->travelTo('2026-03-01 10:00:00');
        $failing = pendingFulfilment();
        $succeeding = pendingFulfilment();
        onPaymentCreatedDispatch(function (PaymentCreated $event) use ($failing) {
            if ($event->payment->is($failing)) {
                throw new RuntimeException('queue unavailable');
            }
        });

        $count = app(PaymentFulfilmentOutbox::class)->dispatchDue();

        expect($count)->toBe(1);
        $this->assertDatabaseHas(OUTBOX_TABLE, ['payment_id' => $failing->id, 'delivered_at' => null, 'attempt_count' => 1]);
        $this->assertDatabaseHas(OUTBOX_TABLE, ['payment_id' => $succeeding->id, 'delivered_at' => '2026-03-01 10:00:00']);
    });

    it('dispatches at most 100 fulfilments per run, oldest due first', function () {
        Event::fake([PaymentCreated::class]);
        $this->travelTo('2026-03-01 10:00:00');
        $newest = pendingFulfilment(['next_attempt_at' => '2026-03-01 09:59:30']);
        foreach (range(1, 100) as $minutesAgo) {
            pendingFulfilment(['next_attempt_at' => now()->subMinutes($minutesAgo)]);
        }
        $outbox = app(PaymentFulfilmentOutbox::class);

        $firstRun = $outbox->dispatchDue();

        expect($firstRun)->toBe(100);
        $this->assertDatabaseHas(OUTBOX_TABLE, ['payment_id' => $newest->id, 'delivered_at' => null]);
        expect(DB::table(OUTBOX_TABLE)->whereNull('delivered_at')->count())->toBe(1);

        $secondRun = $outbox->dispatchDue();

        expect($secondRun)->toBe(1);
        $this->assertDatabaseHas(OUTBOX_TABLE, ['payment_id' => $newest->id, 'delivered_at' => '2026-03-01 10:00:00']);
    });

    it('redispatches a delivered fulfilment that has gone unfulfilled for an hour', function () {
        $this->travelTo('2026-03-01 10:00:00');
        Event::fake([PaymentCreated::class]);
        $lostPayment = pendingFulfilment([
            'delivered_at' => '2026-03-01 09:00:00',
            'attempt_count' => 1,
        ]);
        $recentPayment = pendingFulfilment(['delivered_at' => '2026-03-01 09:00:01']);
        $fulfilledPayment = pendingFulfilment([
            'delivered_at' => '2026-03-01 08:00:00',
            'fulfilled_at' => '2026-03-01 08:00:05',
        ]);

        $dispatched = app(PaymentFulfilmentOutbox::class)->dispatchDue();

        expect($dispatched)->toBe(1);
        Event::assertDispatchedTimes(PaymentCreated::class, 1);
        Event::assertDispatched(PaymentCreated::class, fn (PaymentCreated $event) => $event->payment->is($lostPayment));
        $this->assertDatabaseHas(OUTBOX_TABLE, [
            'payment_id' => $lostPayment->id,
            'delivered_at' => '2026-03-01 10:00:00',
            'attempt_count' => 2,
        ]);
        $this->assertDatabaseHas(OUTBOX_TABLE, ['payment_id' => $recentPayment->id, 'delivered_at' => '2026-03-01 09:00:01']);
        $this->assertDatabaseHas(OUTBOX_TABLE, ['payment_id' => $fulfilledPayment->id, 'delivered_at' => '2026-03-01 08:00:00']);
    });

    it('returns zero when nothing is due', function () {
        Event::fake([PaymentCreated::class]);

        $count = app(PaymentFulfilmentOutbox::class)->dispatchDue();

        expect($count)->toBe(0);
        Event::assertNotDispatched(PaymentCreated::class);
    });
});

describe('markFulfilled', function () {
    it('records when the payment was fulfilled and clears the last error', function () {
        $this->travelTo('2026-03-01 10:00:00');
        $payment = pendingFulfilment([
            'delivered_at' => '2026-03-01 09:59:00',
            'last_error' => 'RuntimeException: earlier failure',
        ]);

        app(PaymentFulfilmentOutbox::class)->markFulfilled($payment->id);

        $this->assertDatabaseHas(OUTBOX_TABLE, [
            'payment_id' => $payment->id,
            'fulfilled_at' => '2026-03-01 10:00:00',
            'last_error' => null,
        ]);
    });

    it('keeps the original fulfilment time when the payment is fulfilled again', function () {
        $this->travelTo('2026-03-01 10:00:00');
        $payment = pendingFulfilment(['delivered_at' => '2026-03-01 09:59:00']);
        $outbox = app(PaymentFulfilmentOutbox::class);
        $outbox->markFulfilled($payment->id);
        $this->travelTo('2026-03-02 10:00:00');

        $outbox->markFulfilled($payment->id);

        $this->assertDatabaseHas(OUTBOX_TABLE, ['payment_id' => $payment->id, 'fulfilled_at' => '2026-03-01 10:00:00']);
    });
});

describe('markFulfilmentFailed', function () {
    it('reopens a delivered fulfilment and schedules it for redispatch', function () {
        $this->travelTo('2026-03-01 10:00:00');
        $payment = pendingFulfilment(['delivered_at' => '2026-03-01 09:59:00', 'attempt_count' => 1]);

        app(PaymentFulfilmentOutbox::class)->markFulfilmentFailed($payment->id, new RuntimeException('donation failed'));

        $this->assertDatabaseHas(OUTBOX_TABLE, [
            'payment_id' => $payment->id,
            'delivered_at' => null,
            'fulfilled_at' => null,
            'attempt_count' => 2,
            'next_attempt_at' => '2026-03-01 10:00:10',
            'last_error' => 'RuntimeException: donation failed',
        ]);
    });

    it('redispatches a reopened fulfilment once its backoff has passed', function () {
        Event::fake([PaymentCreated::class]);
        $this->travelTo('2026-03-01 10:00:00');
        $payment = pendingFulfilment(['delivered_at' => '2026-03-01 09:59:00']);
        $outbox = app(PaymentFulfilmentOutbox::class);
        $outbox->markFulfilmentFailed($payment->id, new RuntimeException('donation failed'));

        $this->travelTo('2026-03-01 10:00:04');
        $beforeBackoff = $outbox->dispatchDue();
        $this->travelTo('2026-03-01 10:00:05');
        $afterBackoff = $outbox->dispatchDue();

        expect($beforeBackoff)->toBe(0)
            ->and($afterBackoff)->toBe(1);
        Event::assertDispatched(PaymentCreated::class, fn (PaymentCreated $event): bool => $event->payment->is($payment));
    });

    it('does not reopen a fulfilment that already succeeded', function () {
        $this->travelTo('2026-03-01 10:00:00');
        $payment = pendingFulfilment([
            'delivered_at' => '2026-03-01 09:58:00',
            'fulfilled_at' => '2026-03-01 09:59:00',
            'attempt_count' => 0,
        ]);

        app(PaymentFulfilmentOutbox::class)->markFulfilmentFailed($payment->id, new RuntimeException('late failure'));

        $this->assertDatabaseHas(OUTBOX_TABLE, [
            'payment_id' => $payment->id,
            'delivered_at' => '2026-03-01 09:58:00',
            'fulfilled_at' => '2026-03-01 09:59:00',
            'attempt_count' => 0,
            'last_error' => null,
        ]);
    });
});
