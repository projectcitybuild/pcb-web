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

/**
 * The server reports every player that is online on it, so that their sessions stay open.
 * Players that are not known yet are ignored.
 */
final class MinecraftOnlinePlayersController extends ApiController
{
    public function __invoke(Request $request, MinecraftPlayerPresence $presence): JsonResponse
    {
        $validated = $request->validate([
            'uuids' => ['present', 'array', 'max:1000'],
            'uuids.*' => ['required', new MinecraftUUIDRule],
        ]);

        $trimmedUuids = collect($validated['uuids'])
            ->map(fn (string $uuid): string => MinecraftUUID::tryParse($uuid)->trimmed())
            ->unique();
        $playerIds = MinecraftPlayer::query()
            ->whereIn('uuid', $trimmedUuids)
            ->pluck('id');

        $presence->syncOnline(
            serverId: (int) $request->attributes->get(RequireServerToken::SERVER_ID_ATTRIBUTE),
            playerIds: $playerIds,
        );

        return response()->json([]);
    }
}
