<?php

namespace App\Core\Domains\Idempotency\Http;

use App\Core\Domains\Idempotency\Data\EventOutcome;
use App\Core\Domains\Idempotency\EventIdempotency;
use App\Core\Domains\Idempotency\Exceptions\EventNotReadyException;
use App\Core\Domains\Idempotency\Exceptions\EventPayloadMismatchException;
use Closure;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Base for idempotent HTTP ingestion of events from one provider.
 *
 * Subclasses declare only their provider and response header prefix. This class bridges
 * domain exceptions to HttpException and converts outcomes to JsonResponse.
 */
abstract class HttpEventIdempotency
{
    public function __construct(
        private readonly EventIdempotency $idempotency,
    ) {}

    abstract protected function provider(): string;

    /**
     * Prefix for the X-…-Replayed and X-…-Processing response headers, e.g. "X-Server-Event".
     */
    abstract protected function headerPrefix(): string;

    /**
     * Reserve an event before dispatching asynchronous work.
     *
     * @param  array<string, mixed>  $payload
     */
    public function reserve(
        int|string $scope,
        string $eventType,
        string $eventId,
        array $payload,
        ?array $processingPayload = null,
    ): ?JsonResponse {
        $outcome = $this->bridge(fn () => $this->idempotency->reserve(
            $this->provider(),
            (string) $scope,
            $eventType,
            $eventId,
            $payload,
            $processingPayload,
        ));

        return $outcome === null ? null : $this->toResponse($outcome);
    }

    /**
     * @param  Closure(object): void  $process
     */
    public function recoverStaleReservations(string $eventType, Closure $process): int
    {
        return $this->idempotency->recoverStaleReservations($this->provider(), $eventType, $process);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  Closure(): (array<string, mixed>|JsonResponse)  $operation
     */
    public function execute(
        int|string $scope,
        string $eventType,
        string $eventId,
        array $payload,
        Closure $operation,
    ): JsonResponse {
        return $this->toResponse($this->bridge(fn () => $this->idempotency->execute(
            $this->provider(),
            (string) $scope,
            $eventType,
            $eventId,
            $payload,
            fn () => $this->toOutcome($operation()),
        )));
    }

    /**
     * Process an event reserved during HTTP ingestion, atomically with its business effect.
     *
     * @param  array<string, mixed>  $payload
     * @param  Closure(): (array<string, mixed>|JsonResponse)  $operation
     */
    public function executeReserved(
        int|string $scope,
        string $eventType,
        string $eventId,
        array $payload,
        Closure $operation,
    ): JsonResponse {
        return $this->toResponse($this->bridge(fn () => $this->idempotency->executeReserved(
            $this->provider(),
            (string) $scope,
            $eventType,
            $eventId,
            $payload,
            fn () => $this->toOutcome($operation()),
        )));
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     *
     * @throws HttpException
     */
    private function bridge(Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (EventPayloadMismatchException $e) {
            throw new HttpException(409, $e->getMessage(), $e);
        } catch (EventNotReadyException $e) {
            throw new HttpException(503, $e->getMessage(), $e);
        }
    }

    /**
     * @param  array<string, mixed>|JsonResponse  $result
     */
    private function toOutcome(array|JsonResponse $result): EventOutcome
    {
        if ($result instanceof JsonResponse) {
            return new EventOutcome($result->getData(true), $result->getStatusCode());
        }

        return new EventOutcome($result, 200);
    }

    private function toResponse(EventOutcome $outcome): JsonResponse
    {
        if ($outcome->processing) {
            return response()->json(['status' => 'processing'], 202)
                ->header($this->headerPrefix().'-Processing', 'true');
        }

        $response = response()->json($outcome->body, $outcome->status);

        return $outcome->replayed
            ? $response->header($this->headerPrefix().'-Replayed', 'true')
            : $response;
    }
}
