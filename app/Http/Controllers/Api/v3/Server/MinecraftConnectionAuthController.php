<?php

namespace App\Http\Controllers\Api\v3\Server;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\MinecraftUUID\Rules\MinecraftUUIDRule;
use App\Domains\MinecraftPlayers\UseCases\ConnectPlayer;
use App\Http\Controllers\ApiController;
use App\Http\Data\Api\v3\Server\Connection\MinecraftConnectionAuthData;
use App\Http\Data\Api\v3\Server\Connection\MinecraftConnectionAuthDataFactory;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class MinecraftConnectionAuthController extends ApiController
{
    public function __construct(
        private readonly ConnectPlayer $connectPlayer,
        private readonly MinecraftConnectionAuthDataFactory $authDataFactory,
    ) {}

    #[OpenApiResponse(status: 200, type: MinecraftConnectionAuthData::class)]
    public function __invoke(Request $request): JsonResponse
    {
        $validated = collect($request->validate([
            'uuid' => ['required', new MinecraftUUIDRule],
            'alias' => 'nullable',
            'ip' => 'ip',
        ]));

        $connection = $this->connectPlayer->prepare(
            uuid: MinecraftUUID::tryParse($validated->get('uuid')),
            alias: $validated->get('alias'),
            ip: $validated->get('ip'),
        );

        // Built before the connection is saved, so `updated_at` is the value from before this join
        $response = $this->authDataFactory->make($connection);

        $this->connectPlayer->record($connection);

        return response()->json($response);
    }
}
