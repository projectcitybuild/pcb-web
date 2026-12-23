<?php

namespace App\Http\Controllers\Api\v3\Server;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\MinecraftUUID\Rules\MinecraftUUIDRule;
use App\Domains\MinecraftPlayers\Services\MinecraftPlayerPresence;
use App\Http\Controllers\ApiController;
use App\Http\Middleware\RequireServerToken;
use App\Models\MinecraftPlayer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class MinecraftConnectionStartController extends ApiController
{
    public function __invoke(Request $request, MinecraftPlayerPresence $presence): JsonResponse
    {
        $validated = $request->validate([
            'uuid' => ['required', new MinecraftUUIDRule],
        ]);

        $player = MinecraftPlayer::whereUuid(MinecraftUUID::tryParse($validated['uuid']))->firstOrFail();

        $presence->start(
            player: $player,
            serverId: (int) $request->attributes->get(RequireServerToken::SERVER_ID_ATTRIBUTE),
        );

        return response()->json([]);
    }
}
