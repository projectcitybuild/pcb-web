<?php

namespace App\Domains\MinecraftPlayers\Data;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use Carbon\CarbonImmutable;

final readonly class PlayerTeleport
{
    public function __construct(
        public string $id,
        public MinecraftUUID $playerUuid,
        public TeleportLocation $from,
        public TeleportLocation $to,
        public CarbonImmutable $teleportedAt,
    ) {}
}
