<?php

namespace App\Domains\MinecraftPlayers\Services;

use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Records which players are online on which server, as sessions that are open until the player leaves.
 */
final class MinecraftPlayerPresence
{
    /**
     * Servers report their online players every minute, so a player is offline after a few missed reports.
     */
    public const ONLINE_TIMEOUT_SECONDS = 180;

    /**
     * An open session is closed after this long without a report. It is longer than the online timeout, so that a
     * delayed connection end can still close its own session.
     */
    public const STALE_SESSION_SECONDS = 600;

    /**
     * Shorter sessions are not recorded, to prevent inflation from reconnect spam. The exception is the player's only
     * session of the day, so that every day the player joined counts in their stats.
     */
    public const MIN_RECORDED_SECONDS = 20;

    public function start(MinecraftPlayer $player, int $serverId): void
    {
        $session = $this->openSession($player->id, $serverId);
        if ($session !== null) {
            $session->update(['last_seen_at' => now()]);
            return;
        }

        MinecraftPlayerSession::create([
            'player_id' => $player->id,
            'server_id' => $serverId,
            'starts_at' => now(),
            'last_seen_at' => now(),
        ]);
    }

    /**
     * Closes the player's open session on the server, or records a closed session if the server did not open one.
     *
     * @return bool Whether a session was recorded
     */
    public function end(MinecraftPlayer $player, int $serverId, int $sessionSeconds): bool
    {
        $session = $this->openSession($player->id, $serverId);
        $startsAt = now()->subSeconds($sessionSeconds);

        if ($this->isIgnoredShortSession($player->id, $startsAt, $sessionSeconds, $session?->id)) {
            $session?->delete();
            return false;
        }

        $attributes = [
            'seconds' => $sessionSeconds,
            'starts_at' => $startsAt,
            'ends_at' => now(),
            'last_seen_at' => now(),
        ];
        if ($session !== null) {
            $session->update($attributes);
        } else {
            MinecraftPlayerSession::create([
                'player_id' => $player->id,
                'server_id' => $serverId,
                ...$attributes,
            ]);
        }

        return true;
    }

    /**
     * Marks the players as online on the server, and opens a session for each player that has none.
     * Players that the server no longer reports are not closed here: their session goes stale instead, so that
     * their connection end, which can arrive after this report, still closes it.
     *
     * @param  Collection<int, int>  $playerIds
     */
    public function syncOnline(int $serverId, Collection $playerIds): void
    {
        $now = now();
        $openSessions = MinecraftPlayerSession::query()
            ->where('server_id', $serverId)
            ->whereNull('ends_at')
            ->whereIn('player_id', $playerIds);

        $playerIdsWithSession = $openSessions->clone()->pluck('player_id');
        $openSessions->update(['last_seen_at' => $now]);

        $newSessions = $playerIds
            ->diff($playerIdsWithSession)
            ->map(fn (int $playerId): array => [
                'player_id' => $playerId,
                'server_id' => $serverId,
                'starts_at' => $now,
                'last_seen_at' => $now,
            ]);

        if ($newSessions->isNotEmpty()) {
            MinecraftPlayerSession::insert($newSessions->values()->all());
        }
    }

    /**
     * Closes open sessions whose server stopped reporting the player, for example after a crash.
     * A session ends when the player was last seen.
     *
     * @return int The number of sessions closed or removed
     */
    public function closeStaleSessions(): int
    {
        $closed = 0;

        MinecraftPlayerSession::query()
            ->whereNull('ends_at')
            ->where('last_seen_at', '<', now()->subSeconds(self::STALE_SESSION_SECONDS))
            ->chunkById(500, function (Collection $sessions) use (&$closed): void {
                foreach ($sessions as $session) {
                    $seconds = (int) $session->starts_at->diffInSeconds($session->last_seen_at);
                    if ($this->isIgnoredShortSession($session->player_id, $session->starts_at, $seconds, $session->id)) {
                        $session->delete();
                    } else {
                        $session->update(['seconds' => $seconds, 'ends_at' => $session->last_seen_at]);
                    }
                    $closed++;
                }
            });

        return $closed;
    }

    /**
     * Finds the servers that the players are online on.
     *
     * @param  list<int>  $playerIds
     * @return Collection<int|string, array<int, string>> UUIDs of the online players, keyed by server ID
     */
    public function onlinePlayerUuidsByServer(array $playerIds): Collection
    {
        return MinecraftPlayerSession::query()
            ->online()
            ->whereIn('minecraft_player_sessions.player_id', $playerIds)
            ->whereNotNull('minecraft_player_sessions.server_id')
            ->join('minecraft_players', 'minecraft_players.id', '=', 'minecraft_player_sessions.player_id')
            ->get(['minecraft_player_sessions.server_id', 'minecraft_players.uuid'])
            ->groupBy('server_id')
            ->map(fn (Collection $sessions): array => $sessions
                ->map(fn (MinecraftPlayerSession $session): string => $session->getAttribute('uuid'))
                ->unique()
                ->values()
                ->all());
    }

    /**
     * Whether the session is too short to record, and the player has another session on the same day.
     */
    private function isIgnoredShortSession(int $playerId, CarbonInterface $startsAt, int $seconds, ?int $sessionId): bool
    {
        if ($seconds >= self::MIN_RECORDED_SECONDS) {
            return false;
        }

        return MinecraftPlayerSession::query()
            ->where('player_id', $playerId)
            ->whereBetween('starts_at', [$startsAt->copy()->startOfDay(), $startsAt->copy()->endOfDay()])
            ->when($sessionId !== null, fn (Builder $query) => $query->whereKeyNot($sessionId))
            ->exists();
    }

    private function openSession(int $playerId, int $serverId): ?MinecraftPlayerSession
    {
        return MinecraftPlayerSession::query()
            ->where('player_id', $playerId)
            ->where('server_id', $serverId)
            ->whereNull('ends_at')
            ->latest('starts_at')
            ->first();
    }
}
