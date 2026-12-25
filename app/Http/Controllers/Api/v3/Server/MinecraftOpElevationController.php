<?php

namespace App\Http\Controllers\Api\v3\Server;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\MinecraftUUID\Rules\MinecraftUUIDRule;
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
    public function grant(Request $request): JsonResponse
    {
        $validated = collect($request->validate([
            'uuid' => ['required', new MinecraftUUIDRule],
            'reason' => ['required'],
        ]));

        $uuid = new MinecraftUUID($validated->get('uuid'));

        $elevation = $this->opElevationService->elevate(
            playerUuid: $uuid,
            reason: $validated->get('reason'),
        );

        return response()->json(PlayerOpElevationApiData::fromModel($elevation), JsonResponse::HTTP_CREATED);
    }

    #[OpenApiResponse(status: 200, type: PlayerOpElevationApiData::class)]
    public function revoke(Request $request): JsonResponse
    {
        $validated = collect($request->validate([
            'uuid' => ['required', new MinecraftUUIDRule],
        ]));

        $uuid = new MinecraftUUID($validated->get('uuid'));

        $elevation = $this->opElevationService->end($uuid);

        return response()->json(PlayerOpElevationApiData::fromModel($elevation));
    }
}
