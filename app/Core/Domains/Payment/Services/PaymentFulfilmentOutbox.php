<?php

namespace App\Core\Domains\Payment\Services;

use App\Core\Domains\Payment\Events\PaymentCreated;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Makes sure every recorded payment eventually dispatches PaymentCreated and is fulfilled by its listeners.
 *
 * `delivered_at` means the event was queued. `fulfilled_at` means a listener finished successfully. A listener that
 * fails permanently reopens the payment via markFulfilmentFailed(), so it is dispatched again.
 *
 * Downstream listeners must be idempotent, because a dispatch can be repeated after a lost acknowledgement.
 */
final class PaymentFulfilmentOutbox
{
    private const string TABLE = 'payment_fulfilment_outbox';
    private const int BATCH_SIZE = 100;

    /** Seconds a claimed row is reserved for one dispatcher before another may retry it. */
    private const int LEASE_SECONDS = 300;

    private const int RETRY_BASE_SECONDS = 5;
    private const int RETRY_MAX_SECONDS = 900;

    /**
     * Must be called inside the transaction that saves the payment.
     */
    public function enqueue(Payment $payment): void
    {
        DB::table(self::TABLE)->insertOrIgnore([
            'payment_id' => $payment->id,
            'attempt_count' => 0,
            'next_attempt_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @return int Number of payments successfully dispatched.
     */
    public function dispatchDue(): int
    {
        $paymentIds = DB::table(self::TABLE)
            ->whereNull('delivered_at')
            ->where('next_attempt_at', '<=', now())
            ->orderBy('next_attempt_at')
            ->limit(self::BATCH_SIZE)
            ->pluck('payment_id');

        $dispatched = 0;
        foreach ($paymentIds as $paymentId) {
            if ($this->dispatch((int) $paymentId)) {
                $dispatched++;
            }
        }

        return $dispatched;
    }

    /**
     * Dispatches one payment's fulfilment if it is still pending and not leased by another dispatcher.
     */
    public function dispatch(int $paymentId): bool
    {
        $claimed = DB::table(self::TABLE)
            ->where('payment_id', $paymentId)
            ->whereNull('delivered_at')
            ->where('next_attempt_at', '<=', now())
            ->update([
                'next_attempt_at' => now()->addSeconds(self::LEASE_SECONDS),
                'updated_at' => now(),
            ]);

        if ($claimed !== 1) {
            return false;
        }

        $payment = Payment::find($paymentId);
        if ($payment === null) {
            return false;
        }

        try {
            PaymentCreated::dispatch($payment);
        } catch (Throwable $exception) {
            $this->recordFailure($paymentId, $exception);

            return false;
        }

        DB::table(self::TABLE)
            ->where('payment_id', $paymentId)
            ->whereNull('delivered_at')
            ->update([
                'delivered_at' => now(),
                'last_error' => null,
                'updated_at' => now(),
            ]);

        return true;
    }

    public function markFulfilled(int $paymentId): void
    {
        DB::table(self::TABLE)
            ->where('payment_id', $paymentId)
            ->whereNull('fulfilled_at')
            ->update([
                'fulfilled_at' => now(),
                'last_error' => null,
                'updated_at' => now(),
            ]);
    }

    /**
     * Reopens a payment whose listener failed permanently, so the scheduled dispatcher queues it again.
     */
    public function markFulfilmentFailed(int $paymentId, Throwable $exception): void
    {
        DB::table(self::TABLE)
            ->where('payment_id', $paymentId)
            ->whereNull('fulfilled_at')
            ->update([
                'delivered_at' => null,
                'updated_at' => now(),
            ]);

        $this->recordFailure($paymentId, $exception);
    }

    private function recordFailure(int $paymentId, Throwable $exception): void
    {
        $attemptCount = (int) DB::table(self::TABLE)
            ->where('payment_id', $paymentId)
            ->value('attempt_count') + 1;

        $delay = min(self::RETRY_MAX_SECONDS, self::RETRY_BASE_SECONDS * (2 ** min(20, $attemptCount - 1)));
        $error = $exception::class.': '.$exception->getMessage();

        DB::table(self::TABLE)
            ->where('payment_id', $paymentId)
            ->whereNull('delivered_at')
            ->update([
                'attempt_count' => $attemptCount,
                'next_attempt_at' => now()->addSeconds($delay),
                'last_error' => mb_substr($error, 0, 1000),
                'updated_at' => now(),
            ]);

        Log::warning('Payment fulfilment dispatch failed and will be retried.', [
            'payment_id' => $paymentId,
            'attempt_count' => $attemptCount,
            'error' => $error,
        ]);
    }
}
