<?php

namespace App\Http\Controllers\Api\v3\Server;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\MinecraftUUID\Rules\MinecraftUUIDRule;
use App\Domains\MinecraftPlayers\Data\PlayerTeleport;
use App\Domains\MinecraftPlayers\Data\TeleportLocation;
use App\Domains\MinecraftPlayers\UseCases\RecordPlayerTeleports;
use App\Http\Controllers\ApiController;
use App\Http\Middleware\RequireServerToken;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class MinecraftPlayerTeleportIngestController extends ApiController
{
    public function store(Request $request, RecordPlayerTeleports $recordTeleports): Response
    {
        $validated = $request->validate([
            'teleports' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'teleports.*.id' => ['required', 'uuid'],
            'teleports.*.player_uuid' => ['required', 'string', new MinecraftUUIDRule],
            'teleports.*.from' => ['required', 'array'],
            'teleports.*.from.world_uuid' => ['required', 'uuid'],
            'teleports.*.from.world_name' => ['required', 'string', 'max:191'],
            'teleports.*.from.x' => ['required', 'numeric'],
            'teleports.*.from.y' => ['required', 'numeric'],
            'teleports.*.from.z' => ['required', 'numeric'],
            'teleports.*.from.pitch' => ['required', 'numeric'],
            'teleports.*.from.yaw' => ['required', 'numeric'],
            'teleports.*.to' => ['required', 'array'],
            'teleports.*.to.world_uuid' => ['required', 'uuid'],
            'teleports.*.to.world_name' => ['required', 'string', 'max:191'],
            'teleports.*.to.x' => ['required', 'numeric'],
            'teleports.*.to.y' => ['required', 'numeric'],
            'teleports.*.to.z' => ['required', 'numeric'],
            'teleports.*.to.pitch' => ['required', 'numeric'],
            'teleports.*.to.yaw' => ['required', 'numeric'],
            'teleports.*.teleported_at' => ['required', 'date'],
        ]);

        $recordTeleports->execute(
            teleports: array_map(
                fn (array $teleport): PlayerTeleport => new PlayerTeleport(
                    id: $teleport['id'],
                    playerUuid: new MinecraftUUID($teleport['player_uuid']),
                    from: TeleportLocation::fromValidatedRequest($teleport['from']),
                    to: TeleportLocation::fromValidatedRequest($teleport['to']),
                    teleportedAt: CarbonImmutable::parse($teleport['teleported_at']),
                ),
                $validated['teleports'],
            ),
            serverId: (int) $request->attributes->get(RequireServerToken::SERVER_ID_ATTRIBUTE),
        );

        return response()->noContent();
    }
}
