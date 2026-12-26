<?php

namespace App\Domains\MinecraftStats\Queries;

use App\Models\MinecraftPlayerSession;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class DaysPlayedQuery
{
    /**
     * The days on which each player was online. A session past midnight counts for both days, and an open session
     * counts until its server last reported the player.
     *
     * @return array<int, array<string, true>> Days as `Y-m-d`, keyed by player
     */
    public function between(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $fromTime = $from->toDateTimeString();
        $sessions = MinecraftPlayerSession::query()
            ->where('starts_at', '<', $until->toDateTimeString())
            ->where(fn (Builder $query) => $query
                ->where('ends_at', '>=', $fromTime)
                ->orWhere(fn (Builder $query) => $query->whereNull('ends_at')->where('last_seen_at', '>=', $fromTime)))
            ->selectRaw(
                'player_id, DATE(GREATEST(starts_at, ?)) AS first_day, '
                    .'DATE(LEAST(COALESCE(ends_at, last_seen_at), ?)) AS last_day',
                [$fromTime, $until->subSecond()->toDateTimeString()],
            )
            ->distinct()
            ->toBase()
            ->cursor();

        $daysPlayed = [];
        foreach ($sessions as $session) {
            $daysPlayed[$session->player_id][$session->first_day] = true;

            if ($session->last_day > $session->first_day) {
                $day = CarbonImmutable::parse($session->first_day, 'UTC')->addDay();
                while ($day->toDateString() <= $session->last_day) {
                    $daysPlayed[$session->player_id][$day->toDateString()] = true;
                    $day = $day->addDay();
                }
            }
        }

        return $daysPlayed;
    }
}
