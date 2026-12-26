<?php

namespace App\Http\Controllers\Api\v3\Server;

use App\Domains\MinecraftServerEvents\Services\ServerEventIdempotency;
use App\Domains\SecurityAlerts\Jobs\ProcessSecurityAlertJob;
use App\Domains\SecurityAlerts\Services\SecurityAlertService;
use App\Http\Middleware\RequireServerToken;
use App\Http\Requests\Api\v3\Server\StoreSecurityAlertRequest;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Bus;

final class MinecraftSecurityAlertController
{
    public function __construct(
        private readonly ServerEventIdempotency $idempotency,
    ) {}

    /**
     * @response array{status: 'ingested', alert_id: int}
     */
    #[OpenApiResponse(
        status: 202,
        description: 'The alert is accepted, or a retry arrived before the alert was processed.',
        type: "array{status: 'accepted'|'processing'}",
    )]
    public function store(StoreSecurityAlertRequest $request): JsonResponse
    {
        $eventId = $request->validated('event_id');
        $payload = Arr::except($request->validated(), ['event_id']);
        $serverId = (int) $request->attributes->get(RequireServerToken::SERVER_ID_ATTRIBUTE);

        $duplicate = $this->idempotency->reserve(
            scope: $serverId,
            eventType: SecurityAlertService::EVENT_TYPE,
            eventId: $eventId,
            payload: $payload,
        );

        if ($duplicate !== null) {
            return $duplicate;
        }

        Bus::dispatch(new ProcessSecurityAlertJob($serverId, $eventId, $payload));

        return response()->json(['status' => 'accepted'], JsonResponse::HTTP_ACCEPTED);
    }
}
