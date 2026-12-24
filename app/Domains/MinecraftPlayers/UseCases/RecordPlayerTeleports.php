<?php

namespace App\Domains\MinecraftPlayers\UseCases;

use App\Core\Data\Exceptions\InvalidInputException;
use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftPlayers\Data\PlayerTeleport;
use App\Domains\MinecraftPlayers\Data\TeleportLocation;
use App\Domains\MinecraftWorlds\Services\MinecraftWorldResolver;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerTeleport;

final class RecordPlayerTeleports
{
    public function __construct(
        private readonly MinecraftWorldResolver $worlds,
    ) {}

    /**
     * Teleports that are already recorded are ignored, so a server can safely send them again.
     *
     * @param  list<PlayerTeleport>  $teleports
     *
     * @throws InvalidInputException if a player does not exist, in which case nothing is recorded
     */
    public function execute(array $teleports, int $serverId): void
    {
        $playerIds = MinecraftPlayer::query()
            ->whereIn('uuid', array_map(fn (PlayerTeleport $teleport): string => $this->playerKey($teleport->playerUuid), $teleports))
            ->pluck('id', 'uuid')
            ->mapWithKeys(fn (int $id, string $uuid): array => [$this->playerKey(new MinecraftUUID($uuid)) => $id]);

        $worldIds = $this->worlds->idsFor(collect($teleports)
            ->flatMap(fn (PlayerTeleport $teleport): array => [$teleport->from->worldUuid, $teleport->to->worldUuid]));

        $rows = [];
        foreach ($teleports as $index => $teleport) {
            $playerId = $playerIds->get($this->playerKey($teleport->playerUuid));
            if ($playerId === null) {
                throw new InvalidInputException("teleports.{$index}.player_uuid", 'The player does not exist.');
            }

            $rows[] = [
                'id' => $teleport->id,
                'player_id' => $playerId,
                'server_id' => $serverId,
                ...$this->locationColumns('from', $teleport->from, $worldIds),
                ...$this->locationColumns('to', $teleport->to, $worldIds),
                'teleported_at' => $teleport->teleportedAt->utc()->format('Y-m-d H:i:s.v'),
            ];
        }

        MinecraftPlayerTeleport::query()->insertOrIgnore($rows);
    }

    private function playerKey(MinecraftUUID $uuid): string
    {
        return strtolower($uuid->trimmed());
    }

    /**
     * @param  array<string, int>  $worldIds
     * @return array<string, float|int|string>
     */
    private function locationColumns(string $end, TeleportLocation $location, array $worldIds): array
    {
        return [
            "{$end}_world_id" => $worldIds[strtolower($location->worldUuid)],
            "{$end}_world_name" => $location->worldName,
            "{$end}_x" => $location->x,
            "{$end}_y" => $location->y,
            "{$end}_z" => $location->z,
            "{$end}_pitch" => $location->pitch,
            "{$end}_yaw" => $location->yaw,
        ];
    }
}
