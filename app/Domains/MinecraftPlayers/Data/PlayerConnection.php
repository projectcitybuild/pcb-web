<?php

namespace App\Domains\MinecraftPlayers\Data;

use App\Models\GameIPBan;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;

/**
 * A player's attempt to join a server, not yet saved.
 */
final readonly class PlayerConnection
{
    public function __construct(
        public MinecraftPlayer $player,
        public ?string $ip,
        public ?GamePlayerBan $playerBan,
        public ?GameIPBan $ipBan,
    ) {}

    public function isBanned(): bool
    {
        return $this->playerBan !== null || $this->ipBan !== null;
    }
}
