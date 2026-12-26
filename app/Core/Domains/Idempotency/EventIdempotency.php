<?php

namespace App\Core\Domains\Idempotency;

use App\Core\Domains\Idempotency\Data\EventOutcome;
use App\Core\Domains\Idempotency\Exceptions\EventNotReadyException;
use App\Core\Domains\Idempotency\Exceptions\EventPayloadMismatchException;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Records receipts keyed by (provider, scope, event_type, event_id)
 * to ensure a repeated event is applied only once.
 */
class EventIdempotency
{
    private const string TABLE = 'event_receipts';

    /**
     * How many times a stale reservation is recovered before it is left for someone to investigate. Recovery runs
     * every few minutes, so without a limit an event that always fails would be retried forever.
     */
    public const int MAX_RECOVERY_ATTEMPTS = 10;

    /**
     * How many times a transaction runs when it loses a race for a row. Laravel retries only the outermost transaction,
     * so code that wraps this class in its own transaction must pass this to it. The LimitLockWait middleware
     * depends on this number, because every attempt can wait for a lock.
     */
    public const int TRANSACTION_ATTEMPTS = 3;

    /**
     * How long a completed receipt is kept. A repeat that arrives later is treated as a new event, so this must be much
     * longer than senders take to retry. Stripe can resend an event for 30 days. PCBridge retries about every 15 minutes
     * but keeps undelivered events forever, so a server that was offline for longer than this could still repeat one.
     */
    public const int RETENTION_DAYS = 90;

    private const int PRUNE_BATCH_SIZE = 1000;

    /**
     * Reserve an event before dispatching asynchronous work.
     *
     * @param  array<string, mixed>  $payload
     */
    public function reserve(
        string $provider,
        string $scope,
        string $eventType,
        string $eventId,
        array $payload,
        ?array $processingPayload = null,
    ): ?EventOutcome {
        $payloadHash = $this->payloadHash($payload);

        $processingPayload = json_encode(
            $processingPayload ?? $payload,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES,
        );

        return DB::transaction(function () use (
            $provider,
            $scope,
            $eventType,
            $eventId,
            $payloadHash,
            $processingPayload,
        ): ?EventOutcome {
            $inserted = DB::table(self::TABLE)->insertOrIgnore([
                ...$this->identityColumns($provider, $scope, $eventType, $eventId),
                'payload_hash' => $payloadHash,
                'processing_payload' => $processingPayload,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $receipt = $this->findReceipt($provider, $scope, $eventType, $eventId);
            $this->assertPayloadMatches($receipt, $payloadHash, $provider, $scope, $eventType, $eventId);

            if ($inserted === 1) {
                return null;
            }

            if ($receipt->response_body === null || $receipt->response_status === null) {
                return new EventOutcome(body: null, status: null, processing: true);
            }

            return $this->storedOutcome($receipt);
        }, attempts: self::TRANSACTION_ATTEMPTS);
    }

    /**
     * @param  Closure(object): void  $process
     */
    public function recoverStaleReservations(string $provider, string $eventType, Closure $process): int
    {
        $receipts = DB::table(self::TABLE)
            ->where('provider', $provider)
            ->where('event_type', $eventType)
            ->whereNull('response_body')
            ->whereNotNull('processing_payload')
            ->where('recovery_attempts', '<', self::MAX_RECOVERY_ATTEMPTS)
            ->where('updated_at', '<=', now()->subMinutes(5))
            ->orderBy('created_at')
            ->limit(100)
            ->get();

        $recovered = 0;

        foreach ($receipts as $receipt) {
            $claimed = $this->receiptQuery($receipt->provider, $receipt->scope, $receipt->event_type, $receipt->event_id)
                ->whereNull('response_body')
                ->where('updated_at', $receipt->updated_at)
                ->update([
                    'recovery_attempts' => DB::raw('recovery_attempts + 1'),
                    'updated_at' => now(),
                ]);

            if ($claimed !== 1) {
                continue;
            }

            if ($receipt->recovery_attempts + 1 >= self::MAX_RECOVERY_ATTEMPTS) {
                Log::error('A reserved event reached its recovery limit and will not be recovered again.', [
                    'provider' => $receipt->provider,
                    'scope' => $receipt->scope,
                    'event_type' => $receipt->event_type,
                    'event_id' => $receipt->event_id,
                    'recovery_attempts' => $receipt->recovery_attempts + 1,
                ]);
            }

            $process($receipt);
            $recovered++;
        }

        return $recovered;
    }

    /**
     * Deletes completed receipts once their retention period has passed. Receipts without a response are always kept,
     * because recovery and investigation need them.
     */
    public function pruneCompleted(): void
    {
        $cutoff = now()->subDays(self::RETENTION_DAYS);

        // The index on updated_at starts with the event type, so each type is pruned separately to use it.
        foreach (DB::table(self::TABLE)->distinct()->pluck('event_type') as $eventType) {
            do {
                $deleted = DB::table(self::TABLE)
                    ->where('event_type', $eventType)
                    ->where('updated_at', '<=', $cutoff)
                    ->whereNotNull('response_body')
                    ->whereNotNull('response_status')
                    ->orderBy('updated_at')
                    ->limit(self::PRUNE_BATCH_SIZE)
                    ->delete();
            } while ($deleted === self::PRUNE_BATCH_SIZE);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  Closure(): EventOutcome  $operation
     */
    public function execute(
        string $provider,
        string $scope,
        string $eventType,
        string $eventId,
        array $payload,
        Closure $operation,
    ): EventOutcome {
        return DB::transaction(function () use ($provider, $scope, $eventType, $eventId, $payload, $operation): EventOutcome {
            $payloadHash = $this->payloadHash($payload);

            $inserted = DB::table(self::TABLE)->insertOrIgnore([
                ...$this->identityColumns($provider, $scope, $eventType, $eventId),
                'payload_hash' => $payloadHash,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $receipt = $this->findReceipt($provider, $scope, $eventType, $eventId);
            $this->assertPayloadMatches($receipt, $payloadHash, $provider, $scope, $eventType, $eventId);

            if ($inserted === 0) {
                if ($receipt->response_body === null || $receipt->response_status === null) {
                    throw new EventNotReadyException('The original event result is not available yet.');
                }

                return $this->storedOutcome($receipt);
            }

            $result = $operation();
            $this->receiptQuery($provider, $scope, $eventType, $eventId)->update([
                'response_body' => json_encode($result->body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
                'response_status' => $result->status,
                'updated_at' => now(),
            ]);

            return $result;
        }, attempts: self::TRANSACTION_ATTEMPTS);
    }

    /**
     * Process an event reserved during HTTP ingestion, atomically with its business effect.
     *
     * @param  array<string, mixed>  $payload
     * @param  Closure(): EventOutcome  $operation
     */
    public function executeReserved(
        string $provider,
        string $scope,
        string $eventType,
        string $eventId,
        array $payload,
        Closure $operation,
    ): EventOutcome {
        if (! $this->receiptExists($provider, $scope, $eventType, $eventId)) {
            return $this->execute($provider, $scope, $eventType, $eventId, $payload, $operation);
        }

        return DB::transaction(function () use ($provider, $scope, $eventType, $eventId, $payload, $operation): EventOutcome {
            $payloadHash = $this->payloadHash($payload);
            $receipt = $this->findReceipt($provider, $scope, $eventType, $eventId);
            $this->assertPayloadMatches($receipt, $payloadHash, $provider, $scope, $eventType, $eventId);

            if ($receipt->response_body !== null && $receipt->response_status !== null) {
                return $this->storedOutcome($receipt);
            }

            $result = $operation();
            $this->receiptQuery($provider, $scope, $eventType, $eventId)->update([
                'processing_payload' => null,
                'response_body' => json_encode($result->body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
                'response_status' => $result->status,
                'updated_at' => now(),
            ]);

            return $result;
        }, attempts: self::TRANSACTION_ATTEMPTS);
    }

    /**
     * @return array<string, mixed>
     */
    private function identityColumns(string $provider, string $scope, string $eventType, string $eventId): array
    {
        return [
            'provider' => $provider,
            'scope' => $scope,
            'server_id' => $provider === 'server' ? (int) $scope : null,
            'event_type' => $eventType,
            'event_id' => $eventId,
        ];
    }

    private function receiptQuery(string $provider, string $scope, string $eventType, string $eventId): Builder
    {
        return DB::table(self::TABLE)
            ->where('provider', $provider)
            ->where('scope', $scope)
            ->where('event_type', $eventType)
            ->where('event_id', $eventId);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function payloadHash(array $payload): string
    {
        return hash('sha256', json_encode(
            $this->sortKeysRecursively($payload),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES,
        ));
    }

    private function storedOutcome(object $receipt): EventOutcome
    {
        return new EventOutcome(
            body: json_decode($receipt->response_body, true, flags: JSON_THROW_ON_ERROR),
            status: $receipt->response_status,
            replayed: true,
        );
    }

    private function receiptExists(string $provider, string $scope, string $eventType, string $eventId): bool
    {
        return $this->receiptQuery($provider, $scope, $eventType, $eventId)->exists();
    }

    private function findReceipt(string $provider, string $scope, string $eventType, string $eventId): object
    {
        $receipt = $this->receiptQuery($provider, $scope, $eventType, $eventId)
            ->lockForUpdate()
            ->first();

        if ($receipt === null) {
            throw new EventNotReadyException('Could not reserve the event for processing.');
        }

        return $receipt;
    }

    private function assertPayloadMatches(
        object $receipt,
        string $payloadHash,
        string $provider,
        string $scope,
        string $eventType,
        string $eventId,
    ): void {
        if (hash_equals($receipt->payload_hash, $payloadHash)) {
            return;
        }

        Log::warning('Event ID was reused with a different payload', [
            'provider' => $provider,
            'scope' => $scope,
            'event_type' => $eventType,
            'event_id' => $eventId,
        ]);
        throw new EventPayloadMismatchException('The event ID was already used with a different payload.');
    }

    /**
     * @param  array<mixed>  $value
     * @return array<mixed>
     */
    private function sortKeysRecursively(array $value): array
    {
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = $this->sortKeysRecursively($item);
            }
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }
}
