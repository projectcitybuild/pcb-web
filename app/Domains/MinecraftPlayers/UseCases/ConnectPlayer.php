<?php

namespace App\Domains\MinecraftPlayers\UseCases;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftBans\Services\IPBanService;
use App\Domains\MinecraftBans\Services\PlayerBanService;
use App\Domains\MinecraftPlayers\Data\PlayerConnection;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerIp;
use Illuminate\Support\Facades\DB;

/**
 * Handles a player joining a server, in two steps: the caller reads the player between them, so
 * that it sees the values from before the save, such as `updated_at`.
 */
final class ConnectPlayer
{
    public function __construct(
        private readonly PlayerBanService $playerBanService,
        private readonly IPBanService $ipBanService,
    ) {}

    /**
     * Finds or creates the player, looks up their bans, and stamps the connection times without saving them.
     */
    public function prepare(MinecraftUUID $uuid, ?string $alias, ?string $ip): PlayerConnection
    {
        $now = now();
        $player = MinecraftPlayer::firstOrCreate($uuid, alias: $alias);
        if ($player->wasRecentlyCreated) {
            $player->refresh(); // Loads the database defaults
        }
        $connection = $this->describe($player, $ip);
        $player->last_connected_at = $now;

        // Only update `last_seen_at` if the user has joined the server at least once.
        // This keeps the field `null` so that clients can determine whether this is a
        // first-time joiner. All users have their `last_seen_at` updated on disconnect.
        if (! $connection->isBanned() && $player->last_seen_at !== null) {
            $player->last_seen_at = $now;
        }

        return $connection;
    }

    /**
     * Looks up a player who is online already, without changing anything.
     *
     * @return PlayerConnection|null Null if the player does not exist
     */
    public function inspect(MinecraftUUID $uuid, ?string $ip): ?PlayerConnection
    {
        $player = MinecraftPlayer::whereUuid($uuid)->first();

        return $player === null ? null : $this->describe($player, $ip);
    }

    /**
     * Saves the player and counts the connection from their IP address.
     */
    public function record(PlayerConnection $connection): void
    {
        $connection->player->save();

        if (empty($connection->ip)) {
            return;
        }

        // Insert or update (and increment times_connected)
        MinecraftPlayerIp::upsert(
            values: [
                [
                    'player_id' => $connection->player->id,
                    'ip' => $connection->ip,
                    'times_connected' => 1,
                ],
            ],
            uniqueBy: ['player_id', 'ip'],
            update: [
                'times_connected' => DB::raw('times_connected + 1'),
                'updated_at',
            ],
        );
    }

    private function describe(MinecraftPlayer $player, ?string $ip): PlayerConnection
    {
        $player->load(['account.roles', 'account.donationPerks.donationTier.role']);

        return new PlayerConnection(
            player: $player,
            ip: $ip,
            playerBan: $this->playerBanService->firstActive($player),
            ipBan: $ip === null ? null : $this->ipBanService->find(ip: $ip),
        );
    }
}
