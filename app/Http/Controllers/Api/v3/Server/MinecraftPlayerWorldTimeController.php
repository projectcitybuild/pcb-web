<?php

namespace App\Http\Controllers\Api\v3\Server;

use App\Domains\MinecraftServerEvents\Services\ServerEventIdempotency;
use App\Domains\MinecraftStats\Services\PlayerStatsService;
use App\Http\Middleware\RequireServerToken;
use App\Http\Requests\Api\v3\Server\StoreMinecraftPlayerWorldTimesRequest;
use Illuminate\Http\JsonResponse;

class MinecraftPlayerWorldTimeController
{
    /**
     * @response JsonResponse<null, 204>
     */
    public function store(
        StoreMinecraftPlayerWorldTimesRequest $request,
        ServerEventIdempotency $idempotency,
        PlayerStatsService $playerStats,
    ): JsonResponse {
        $validated = $request->validated();

        return $idempotency->execute(
            scope: (int) $request->attributes->get(RequireServerToken::SERVER_ID_ATTRIBUTE),
            eventType: 'minecraft.player_world_time',
            eventId: $request->validated('event_id'),
            payload: ['increments' => $validated['increments']],
            operation: function () use ($validated, $playerStats) {
                $playerStats->incrementWorldTimes($validated['increments']);

                return response()->json([], 204);
            },
        );
    }
}
