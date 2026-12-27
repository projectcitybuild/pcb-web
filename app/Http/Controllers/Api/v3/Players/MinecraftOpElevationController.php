<?php

namespace App\Http\Controllers\Api\v3\Players;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftPim\Services\OpElevationService;
use App\Http\Controllers\ApiController;
use App\Http\Data\Api\v3\Server\PlayerOpElevationApiData;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class MinecraftOpElevationController extends ApiController
{
    public function __construct(
        private readonly OpElevationService $opElevationService,
    ) {}

    #[OpenApiResponse(status: JsonResponse::HTTP_CREATED, type: PlayerOpElevationApiData::class)]
    public function store(Request $request, MinecraftUUID $uuid): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required'],
        ]);

        $elevation = $this->opElevationService->elevate(
            playerUuid: $uuid,
            reason: $validated['reason'],
        );

        return response()->json(PlayerOpElevationApiData::fromModel($elevation), JsonResponse::HTTP_CREATED);
    }

    #[OpenApiResponse(status: 200, type: PlayerOpElevationApiData::class)]
    public function destroy(MinecraftUUID $uuid): JsonResponse
    {
        $elevation = $this->opElevationService->end($uuid);

        return response()->json(PlayerOpElevationApiData::fromModel($elevation));
    }
}
