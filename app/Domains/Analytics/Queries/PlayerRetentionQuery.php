<?php

namespace App\Domains\Analytics\Queries;

use App\Core\Data\DayRange;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;
use Carbon\CarbonImmutable;

/**
 * Whether players come back. All days are UTC calendar days.
 */
final readonly class PlayerRetentionQuery
{
    /**
     * A regular played on at least this many days of the period.
     */
    public const REGULAR_MIN_DAYS_PLAYED = 5;

    public const REGULAR_PERIOD_DAYS = 30;

    /**
     * Ranges longer than these many days use wider columns, so that the graph stays readable.
     */
    private const MAX_DAYS_BY_DAY = 92;

    private const COHORT_WEEKS = 12;

    /**
     * How many days after joining each retention window starts, by its key.
     */
    private const RETENTION_WINDOWS = ['day1' => 1, 'day7' => 7, 'day30' => 30];

    /**
     * Players do not play every day, so a player is retained if they play on any day of the window.
     */
    private const RETENTION_WINDOW_DAYS = 7;

    private const LAPSED_AFTER_DAYS = 14;
    private const LAPSED_REGULARS_LIMIT = 20;

    public function __construct(
        private NewPlayersQuery $newPlayers,
        private DaysPlayedQuery $daysPlayed,
    ) {}

    /**
     * How many players were active, compared with the same number of days directly before the range.
     *
     * @return array{
     *     current: array{dailyActive: float, weeklyActive: int, monthlyActive: int, newPlayers: int, returningPlayers: int, medianSessionSeconds: int|null},
     *     previous: array{dailyActive: float, weeklyActive: int, monthlyActive: int, newPlayers: int, returningPlayers: int, medianSessionSeconds: int|null},
     *     interval: 'day'|'week',
     *     timeline: list<array{start: string, newPlayers: int, returningPlayers: int}>,
     *     accounts: array{linked: int, notLinked: int},
     * }
     */
    public function activity(DayRange $range): array
    {
        $previousRange = $range->previous();
        $daysPlayed = $this->daysPlayedForSummary($range);
        $joinDays = $this->joinDays($range->startsAt(), $range->endsAt());
        $intervalDays = $range->days() <= self::MAX_DAYS_BY_DAY ? 1 : 7;

        return [
            'current' => $this->summary($range, $daysPlayed, $joinDays),
            'previous' => $this->summary(
                $previousRange,
                $this->daysPlayedForSummary($previousRange),
                $this->joinDays($previousRange->startsAt(), $previousRange->endsAt()),
            ),
            'interval' => $intervalDays === 1 ? 'day' : 'week',
            'timeline' => $this->timeline($range, $intervalDays, $daysPlayed, $joinDays),
            'accounts' => $this->accounts($range, $daysPlayed),
        ];
    }

    /**
     * How many of the players who joined in each recent week came back, oldest week first. A count is null until the
     * whole window has passed for everybody who joined that week.
     *
     * The windows do not contain each other, so the funnel counts who played in a window or later instead. It stops at
     * the end of the last window, and leaves out unfinished weeks, so that everybody had the same time to come back.
     *
     * @return array{
     *     cohorts: list<array{week: string, players: int, day1: int|null, day7: int|null, day30: int|null}>,
     *     retentionFunnel: array{players: int, day1: int, day7: int, day30: int},
     * }
     */
    public function recentNewPlayers(): array
    {
        $today = CarbonImmutable::today('UTC');
        $firstWeek = $today->startOfWeek(CarbonImmutable::MONDAY)->subWeeks(self::COHORT_WEEKS - 1);
        $now = CarbonImmutable::now('UTC')->addSecond();

        $daysPlayed = $this->daysPlayed->between($firstWeek, $now);
        $playersByWeek = [];
        foreach ($this->joinDays($firstWeek, $now) as $playerId => $joinDay) {
            $week = CarbonImmutable::parse($joinDay, 'UTC')->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
            $playersByWeek[$week][$playerId] = $joinDay;
        }

        $lastDay = max(self::RETENTION_WINDOWS) + self::RETENTION_WINDOW_DAYS - 1;
        $cohorts = [];
        $funnelPlayers = [];
        for ($index = 0; $index < self::COHORT_WEEKS; $index++) {
            $week = $firstWeek->addWeeks($index);
            $players = $playersByWeek[$week->toDateString()] ?? [];
            $returned = array_map(
                fn (int $startDay): ?int => $week->addDays(6 + $startDay + self::RETENTION_WINDOW_DAYS - 1)->lt($today)
                    ? $this->countReturned($players, $daysPlayed, $startDay, $startDay + self::RETENTION_WINDOW_DAYS - 1)
                    : null,
                self::RETENTION_WINDOWS,
            );
            $cohorts[] = [
                'week' => $week->toDateString(),
                'players' => count($players),
                ...$returned,
            ];

            if ($week->addDays(6 + $lastDay)->lt($today)) {
                $funnelPlayers += $players;
            }
        }

        return [
            'cohorts' => $cohorts,
            'retentionFunnel' => [
                'players' => count($funnelPlayers),
                ...array_map(
                    fn (int $startDay): int => $this->countReturned($funnelPlayers, $daysPlayed, $startDay, $lastDay),
                    self::RETENTION_WINDOWS,
                ),
            ],
        ];
    }

    /**
     * Players who used to play often but have stopped, most active first. Banned players did not choose to stop, so
     * they are left out.
     *
     * @return array{total: int, players: list<array{id: int, name: string|null, uuid: string, daysPlayed: int, lastPlayedAt: string}>}
     */
    public function lapsedRegulars(): array
    {
        $lapsedBefore = CarbonImmutable::today('UTC')->subDays(self::LAPSED_AFTER_DAYS);

        $regulars = MinecraftPlayerSession::query()
            ->where('starts_at', '>=', $lapsedBefore->subDays(self::REGULAR_PERIOD_DAYS)->toDateTimeString())
            ->whereNotIn('player_id', GamePlayerBan::query()->active()->select('banned_player_id'))
            ->selectRaw(
                'player_id, COUNT(DISTINCT DATE(starts_at)) AS days_played, '
                    .'MAX(COALESCE(ends_at, last_seen_at, starts_at)) AS last_played_at',
            )
            ->groupBy('player_id')
            ->having('days_played', '>=', self::REGULAR_MIN_DAYS_PLAYED)
            ->having('last_played_at', '<', $lapsedBefore->toDateTimeString())
            ->orderByDesc('days_played')
            ->orderByDesc('last_played_at')
            ->orderBy('player_id')
            ->toBase()
            ->get();

        $shown = $regulars->take(self::LAPSED_REGULARS_LIMIT);
        $players = MinecraftPlayer::query()
            ->without('lastLocationWorld')
            ->whereKey($shown->pluck('player_id'))
            ->get(['id', 'uuid', 'alias'])
            ->keyBy('id');

        return [
            'total' => $regulars->count(),
            'players' => $shown->map(fn (object $row): array => [
                'id' => (int) $row->player_id,
                'name' => $players[$row->player_id]->alias,
                'uuid' => $players[$row->player_id]->uuid,
                'daysPlayed' => (int) $row->days_played,
                'lastPlayedAt' => CarbonImmutable::parse($row->last_played_at, 'UTC')->toIso8601String(),
            ])->values()->all(),
        ];
    }

    /**
     * The monthly players of a range can start before the range itself.
     *
     * @return array<int, array<string, true>>
     */
    private function daysPlayedForSummary(DayRange $range): array
    {
        return $this->daysPlayed->between(
            $range->startsAt()->min($range->lastDay->subDays(29)->startOfDay()),
            $range->endsAt(),
        );
    }

    /**
     * @param  array<int, array<string, true>>  $daysPlayed
     * @param  array<int, string>  $joinDays
     * @return array{dailyActive: float, weeklyActive: int, monthlyActive: int, newPlayers: int, returningPlayers: int, medianSessionSeconds: int|null}
     */
    private function summary(DayRange $range, array $daysPlayed, array $joinDays): array
    {
        $playersPerDay = $this->playersPerPeriod($range, 1, $daysPlayed);
        $firstDay = $range->firstDay->toDateString();
        $lastDay = $range->lastDay->toDateString();
        $newPlayers = count(array_filter($joinDays, fn (string $day): bool => $day >= $firstDay && $day <= $lastDay));
        $activePlayers = $this->countActive($daysPlayed, $firstDay, $lastDay);

        return [
            'dailyActive' => round(array_sum(array_map(count(...), $playersPerDay)) / $range->days(), 1),
            'weeklyActive' => $this->countActive($daysPlayed, $range->lastDay->subDays(6)->toDateString(), $lastDay),
            'monthlyActive' => $this->countActive($daysPlayed, $range->lastDay->subDays(29)->toDateString(), $lastDay),
            'newPlayers' => $newPlayers,
            'returningPlayers' => max(0, $activePlayers - $newPlayers),
            'medianSessionSeconds' => $this->medianSessionSeconds($range),
        ];
    }

    /**
     * @param  array<int, array<string, true>>  $daysPlayed
     * @param  array<int, string>  $joinDays
     * @return list<array{start: string, newPlayers: int, returningPlayers: int}>
     */
    private function timeline(DayRange $range, int $intervalDays, array $daysPlayed, array $joinDays): array
    {
        $timeline = [];

        foreach ($this->playersPerPeriod($range, $intervalDays, $daysPlayed) as $index => $players) {
            $start = $range->firstDay->addDays($index * $intervalDays);
            $firstDay = $start->toDateString();
            $lastDay = $start->addDays($intervalDays - 1)->toDateString();
            $newPlayers = count(array_filter(
                array_intersect_key($joinDays, $players),
                fn (string $day): bool => $day >= $firstDay && $day <= $lastDay,
            ));

            $timeline[] = [
                'start' => $firstDay,
                'newPlayers' => $newPlayers,
                'returningPlayers' => count($players) - $newPlayers,
            ];
        }

        return $timeline;
    }

    /**
     * How many of the players who were active in the range have a linked account now. This includes players who linked
     * their account after the range.
     *
     * @param  array<int, array<string, true>>  $daysPlayed
     * @return array{linked: int, notLinked: int}
     */
    private function accounts(DayRange $range, array $daysPlayed): array
    {
        $activePlayers = $this->activePlayers($daysPlayed, $range->firstDay->toDateString(), $range->lastDay->toDateString());
        $linkedPlayers = MinecraftPlayer::query()->whereNotNull('account_id')->toBase()->pluck('account_id', 'id')->all();
        $linked = count(array_intersect_key($activePlayers, $linkedPlayers));

        return [
            'linked' => $linked,
            'notLinked' => count($activePlayers) - $linked,
        ];
    }

    /**
     * The players who were active in each period of the range, keyed by player.
     *
     * @param  array<int, array<string, true>>  $daysPlayed
     * @return list<array<int, true>>
     */
    private function playersPerPeriod(DayRange $range, int $intervalDays, array $daysPlayed): array
    {
        $periodByDay = [];
        for ($index = 0; $index < $range->days(); $index++) {
            $periodByDay[$range->firstDay->addDays($index)->toDateString()] = intdiv($index, $intervalDays);
        }

        $periods = array_fill(0, (int) ceil($range->days() / $intervalDays), []);
        foreach ($daysPlayed as $playerId => $days) {
            foreach (array_intersect_key($periodByDay, $days) as $period) {
                $periods[$period][$playerId] = true;
            }
        }

        return $periods;
    }

    /**
     * @param  array<int, array<string, true>>  $daysPlayed
     */
    private function countActive(array $daysPlayed, string $firstDay, string $lastDay): int
    {
        return count($this->activePlayers($daysPlayed, $firstDay, $lastDay));
    }

    /**
     * Only the players who played from `$firstDay` to `$lastDay`, both included.
     *
     * @param  array<int, array<string, true>>  $daysPlayed
     * @return array<int, array<string, true>>
     */
    private function activePlayers(array $daysPlayed, string $firstDay, string $lastDay): array
    {
        return array_filter(
            $daysPlayed,
            fn (array $days): bool => array_any(
                $days,
                fn (bool $played, string $day): bool => $day >= $firstDay && $day <= $lastDay,
            ),
        );
    }

    /**
     * How many players played from `$startDay` to `$endDay` days after they joined, both included.
     *
     * @param  array<int, string>  $joinDays
     * @param  array<int, array<string, true>>  $daysPlayed
     */
    private function countReturned(array $joinDays, array $daysPlayed, int $startDay, int $endDay): int
    {
        $returned = 0;

        foreach ($joinDays as $playerId => $joinDay) {
            $windowStart = CarbonImmutable::parse($joinDay, 'UTC')->addDays($startDay);
            $windowDays = [];
            for ($index = 0; $index <= $endDay - $startDay; $index++) {
                $windowDays[$windowStart->addDays($index)->toDateString()] = true;
            }

            if (array_intersect_key($daysPlayed[$playerId] ?? [], $windowDays) !== []) {
                $returned++;
            }
        }

        return $returned;
    }

    /**
     * @return array<int, string> The day each new player joined as `Y-m-d`, keyed by player
     */
    private function joinDays(CarbonImmutable $from, CarbonImmutable $until): array
    {
        return $this->newPlayers->joinedBetween($from, $until)
            ->pluck('joined_at', 'player_id')
            ->map(fn (string $joinedAt): string => substr($joinedAt, 0, 10))
            ->all();
    }

    /**
     * The median, because a few players who stay online all day would distort an average.
     */
    private function medianSessionSeconds(DayRange $range): ?int
    {
        $median = MinecraftPlayerSession::query()
            ->where('starts_at', '>=', $range->startsAt()->toDateTimeString())
            ->where('starts_at', '<', $range->endsAt()->toDateTimeString())
            ->whereNotNull('seconds')
            ->pluck('seconds')
            ->median();

        return $median === null ? null : (int) round($median);
    }
}
