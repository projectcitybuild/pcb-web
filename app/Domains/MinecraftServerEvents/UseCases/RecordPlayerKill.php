<?php

namespace App\Domains\MinecraftServerEvents\UseCases;

use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerKill;
use Carbon\Carbon;

final class RecordPlayerKill
{
    /**
     * Records a kill once per event ID.
     *
     * @param  string  $attackerUuid  Trimmed UUID.
     * @param  string  $victimUuid  Trimmed UUID.
     * @return MinecraftPlayerKill|null Null when either player does not exist.
     */
    public function execute(
        string $eventId,
        string $attackerUuid,
        string $victimUuid,
        ?string $weapon,
        string $killedAt,
    ): ?MinecraftPlayerKill {
        $players = MinecraftPlayer::query()
            ->whereIn('uuid', [$attackerUuid, $victimUuid])
            ->get()
            ->keyBy('uuid');

        if (! $players->has($attackerUuid) || ! $players->has($victimUuid)) {
            return null;
        }

        return MinecraftPlayerKill::query()->where('event_id', $eventId)->first()
            ?? MinecraftPlayerKill::query()->create([
                'event_id' => $eventId,
                'player_id' => $players->get($attackerUuid)->id,
                'victim_player_id' => $players->get($victimUuid)->id,
                'weapon' => $weapon,
                'killed_at' => Carbon::parse($killedAt)->utc(),
            ]);
    }
}
