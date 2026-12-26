<?php

namespace App\Domains\MinecraftStats\Queries;

use App\Core\Data\DayRange;
use App\Models\MinecraftPlayerSession;
use App\Models\MinecraftPlayerWorldTime;
use App\Models\MinecraftWorld;
use Illuminate\Database\Eloquent\Builder;

final class ServerAnalyticsQuery
{
    private const TOP_WORLD_LIMIT = 10;

    /**
     * Ranges longer than these many days use wider columns, so that the graph stays readable.
     */
    private const MAX_DAYS_BY_HOUR = 7;

    private const MAX_DAYS_BY_DAY = 92;

    /**
     * How many players were online at the same time, worked out from when their sessions started and ended.
     *
     * @return array{
     *     interval: 'hour'|'day'|'week',
     *     peak: int,
     *     average: float,
     *     timeline: list<array{start: string, players: int}>,
     *     busyHours: list<list<float|null>>,
     * }
     */
    public function playersOnline(DayRange $range): array
    {
        [$interval, $bucketSeconds] = match (true) {
            $range->days() <= self::MAX_DAYS_BY_HOUR => ['hour', 60 * 60],
            $range->days() <= self::MAX_DAYS_BY_DAY => ['day', 24 * 60 * 60],
            default => ['week', 7 * 24 * 60 * 60],
        };
        $startsAt = $range->startsAt();
        $rangeSeconds = $range->endsAt()->getTimestamp() - $startsAt->getTimestamp();

        [$changes, $onlineSeconds] = $this->onlineChanges($range, $rangeSeconds);
        $peaks = $this->peaks($changes, (int) ceil($rangeSeconds / $bucketSeconds), $bucketSeconds);

        return [
            'interval' => $interval,
            'peak' => max([0, ...$peaks]),
            'average' => $rangeSeconds === 0 ? 0.0 : round($onlineSeconds / $rangeSeconds, 1),
            'timeline' => array_map(function (int $index, int $players) use ($startsAt, $bucketSeconds, $interval): array {
                $start = $startsAt->addSeconds($index * $bucketSeconds);

                return [
                    'start' => $interval === 'hour' ? $start->toIso8601String() : $start->toDateString(),
                    'players' => $players,
                ];
            }, array_keys($peaks), $peaks),
            'busyHours' => $this->busyHours($range, $changes, $rangeSeconds),
        ];
    }

    /**
     * Time spent in each world by all players, longest first. The time is a running total without dates.
     *
     * @return array{totalSeconds: int, otherSeconds: int, worlds: list<array{uuid: string, name: string|null, seconds: int}>}
     */
    public function worldPlayTime(): array
    {
        $worlds = MinecraftPlayerWorldTime::query()
            ->join('minecraft_worlds', 'minecraft_worlds.id', '=', 'minecraft_player_world_times.world_id')
            ->selectRaw(
                'minecraft_worlds.uuid, minecraft_worlds.name, '
                    .'SUM(survival_time + creative_time + adventure_time + spectator_time) AS seconds',
            )
            ->groupBy('minecraft_worlds.id', 'minecraft_worlds.uuid', 'minecraft_worlds.name')
            ->having('seconds', '>', 0)
            ->orderByDesc('seconds')
            ->orderBy('minecraft_worlds.uuid')
            ->toBase()
            ->get()
            ->map(fn (object $row): array => [
                'uuid' => $row->uuid,
                'name' => $row->name === MinecraftWorld::placeholderName($row->uuid) ? null : $row->name,
                'seconds' => (int) $row->seconds,
            ]);

        return [
            'totalSeconds' => (int) $worlds->sum('seconds'),
            'otherSeconds' => (int) $worlds->slice(self::TOP_WORLD_LIMIT)->sum('seconds'),
            'worlds' => $worlds->take(self::TOP_WORLD_LIMIT)->values()->all(),
        ];
    }

    /**
     * Time spent in survival and in creative by all players. The time is a running total without dates.
     *
     * @return array{survivalSeconds: int, creativeSeconds: int}
     */
    public function survivalAndCreativePlayTime(): array
    {
        $totals = MinecraftPlayerWorldTime::query()
            ->selectRaw('SUM(survival_time) AS survival, SUM(creative_time) AS creative')
            ->toBase()
            ->first();

        return [
            'survivalSeconds' => (int) ($totals->survival ?? 0),
            'creativeSeconds' => (int) ($totals->creative ?? 0),
        ];
    }

    /**
     * How the number of online players changes during the range, by the seconds since its start. An open session
     * counts until its server last reported the player.
     *
     * @return array{0: array<int, int>, 1: int} The changes in order, and the total time of all sessions in the range
     */
    private function onlineChanges(DayRange $range, int $rangeSeconds): array
    {
        $from = $range->startsAt()->toDateTimeString();
        $sessions = MinecraftPlayerSession::query()
            ->where('starts_at', '<', $range->endsAt()->toDateTimeString())
            ->where(fn (Builder $query) => $query
                ->where('ends_at', '>', $from)
                ->orWhere(fn (Builder $query) => $query->whereNull('ends_at')->where('last_seen_at', '>', $from)))
            ->selectRaw(
                'TIMESTAMPDIFF(SECOND, ?, starts_at) AS start_second, '
                    .'TIMESTAMPDIFF(SECOND, ?, COALESCE(ends_at, last_seen_at)) AS end_second',
                [$from, $from],
            )
            ->toBase()
            ->cursor();

        $changes = [];
        $onlineSeconds = 0;

        foreach ($sessions as $session) {
            $start = max(0, (int) $session->start_second);
            $end = min($rangeSeconds, (int) $session->end_second);

            if ($end <= $start) {
                continue;
            }

            $changes[$start] = ($changes[$start] ?? 0) + 1;
            $changes[$end] = ($changes[$end] ?? 0) - 1;
            $onlineSeconds += $end - $start;
        }

        ksort($changes);

        return [$changes, $onlineSeconds];
    }

    /**
     * The average number of players online in each hour of the week, per weekday from Monday and then per UTC hour.
     * It is null for an hour that is not in the range.
     *
     * @param  array<int, int>  $changes
     * @return list<list<float|null>>
     */
    private function busyHours(DayRange $range, array $changes, int $rangeSeconds): array
    {
        $firstHourOfWeek = ($range->firstDay->dayOfWeekIso - 1) * 24;
        $hourOfWeek = fn (int $second): int => ($firstHourOfWeek + intdiv($second, 60 * 60)) % (7 * 24);

        $elapsedSeconds = array_fill(0, 7 * 24, 0);
        for ($second = 0; $second < $rangeSeconds; $second += 60 * 60) {
            $elapsedSeconds[$hourOfWeek($second)] += min(60 * 60, $rangeSeconds - $second);
        }

        $onlineSeconds = array_fill(0, 7 * 24, 0);
        $online = 0;
        $second = 0;
        foreach ($changes as $changeSecond => $change) {
            while ($second < $changeSecond) {
                $nextHour = (intdiv($second, 60 * 60) + 1) * 60 * 60;
                $until = min($changeSecond, $nextHour);
                $onlineSeconds[$hourOfWeek($second)] += $online * ($until - $second);
                $second = $until;
            }
            $online += $change;
        }

        return array_chunk(array_map(
            fn (int $online, int $elapsed): ?float => $elapsed === 0 ? null : round($online / $elapsed, 1),
            $onlineSeconds,
            $elapsedSeconds,
        ), 24);
    }

    /**
     * The most players online at once within each bucket.
     *
     * @param  array<int, int>  $changes
     * @return list<int>
     */
    private function peaks(array $changes, int $bucketCount, int $bucketSeconds): array
    {
        $peaks = array_fill(0, $bucketCount, 0);
        $online = 0;
        $bucket = 0;

        foreach ($changes as $second => $change) {
            // Until this change, the players who were already online stay online in every bucket that has started.
            while ($bucket < $bucketCount && $bucket * $bucketSeconds < $second) {
                $peaks[$bucket] = max($peaks[$bucket], $online);
                $bucket++;
            }

            $online += $change;
            $current = intdiv($second, $bucketSeconds);

            if ($current < $bucketCount) {
                $peaks[$current] = max($peaks[$current], $online);
            }

            // The bucket of this change can still be running when the next change happens.
            $bucket = min($bucket, $current);
        }

        return $peaks;
    }
}
