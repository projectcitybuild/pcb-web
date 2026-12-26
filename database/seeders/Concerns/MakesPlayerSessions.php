<?php

namespace Database\Seeders\Concerns;

use Carbon\CarbonImmutable;

trait MakesPlayerSessions
{
    /**
     * How busy each UTC hour is compared with the others: quiet in the European morning, busy from the European
     * evening until the American night.
     */
    private const HOUR_WEIGHTS = [8, 7, 6, 4, 3, 2, 1, 1, 1, 1, 2, 2, 3, 3, 4, 5, 6, 8, 9, 10, 10, 9, 9, 8];

    /**
     * A session that starts on the day, or null if it would not have ended yet.
     *
     * @return array{player_id: int, server_id: int|null, seconds: int, starts_at: string, ends_at: string, last_seen_at: string}|null
     */
    private function makeSession(int $playerId, ?int $serverId, CarbonImmutable $day): ?array
    {
        $startsAt = $day->startOfDay()
            ->addHours($this->weightedKey(self::HOUR_WEIGHTS))
            ->addSeconds(random_int(0, 3599));
        // Most sessions are short, and a few are very long.
        $seconds = (int) (60 + 14_400 * (random_int(0, 1000) / 1000) ** 2.5);
        $endsAt = $startsAt->addSeconds($seconds);

        if ($endsAt->isFuture()) {
            return null;
        }

        return [
            'player_id' => $playerId,
            'server_id' => $serverId,
            'seconds' => $seconds,
            'starts_at' => $startsAt->toDateTimeString(),
            'ends_at' => $endsAt->toDateTimeString(),
            'last_seen_at' => $endsAt->toDateTimeString(),
        ];
    }

    /**
     * Whether a player plays on a day, if they play on this percentage of days. Weekends are busier.
     */
    private function playsOn(CarbonImmutable $day, int $percent): bool
    {
        return random_int(1, 100) <= $percent * ($day->isWeekend() ? 1.4 : 0.85);
    }

    /**
     * A random key, where a key with twice the weight is picked twice as often.
     *
     * @template TKey of array-key
     *
     * @param  non-empty-array<TKey, int>  $weights
     * @return TKey
     */
    private function weightedKey(array $weights): int|string
    {
        $remaining = random_int(1, array_sum($weights));

        foreach ($weights as $key => $weight) {
            $remaining -= $weight;
            if ($remaining <= 0) {
                return $key;
            }
        }

        return array_key_last($weights);
    }
}
