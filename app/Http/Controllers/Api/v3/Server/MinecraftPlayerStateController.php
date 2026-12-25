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

final class MinecraftPlayerStateController extends ApiController
{
    /**
     * Returns the current data of a player who is online already. Unlike `connection/authorize`, this does not count
     * as a connection.
     */
    #[OpenApiResponse(status: 200, type: MinecraftConnectionAuthData::class)]
    public function __invoke(
        Request $request,
        ConnectPlayer $connectPlayer,
        MinecraftConnectionAuthDataFactory $authDataFactory,
    ): JsonResponse {
        // A POST, so that the IP address isn't in the URL and the access logs
        $validated = $request->validate([
            'uuid' => ['required', new MinecraftUUIDRule],
            'ip' => ['nullable', 'ip'],
        ]);

        $connection = $connectPlayer->inspect(
            uuid: MinecraftUUID::tryParse($validated['uuid']),
            ip: $validated['ip'] ?? null,
        );
        abort_if($connection === null, code: 404, message: 'Player not found');

        return response()->json($authDataFactory->make($connection));
    }
}
