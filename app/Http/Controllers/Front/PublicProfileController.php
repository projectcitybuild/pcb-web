<?php

namespace App\Http\Controllers\Front;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;
use App\Models\MinecraftPlayerWorldTime;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PublicProfileController
{
    public function show(MinecraftUUID $uuid): View
    {
        $player = MinecraftPlayer::query()
            ->with([
                'account.roles',
                'account.badges' => function (Relation $query): void {
                    $query->where('list_hidden', false);
                },
            ])
            ->whereUuid($uuid)
            ->firstOrFail();

        $today = Carbon::today();
        $firstDay = $today->copy()->subDays(364);
        $activeDates = MinecraftPlayerSession::query()
            ->where('player_id', $player->id)
            ->where('starts_at', '>=', $firstDay->toDateTimeString())
            ->where('starts_at', '<', $today->copy()->addDay()->toDateTimeString())
            ->selectRaw('DATE(starts_at) as session_date')
            ->distinct()
            ->pluck('session_date');
        $activeDateLookup = array_fill_keys($activeDates->all(), true);

        $activityWeeks = [];
        $weekStart = $firstDay->copy()->startOfWeek(Carbon::MONDAY);
        $calendarEnd = $today->copy()->endOfWeek(Carbon::SUNDAY);

        while ($weekStart->lessThanOrEqualTo($calendarEnd)) {
            $days = [];
            $monthLabel = null;

            for ($dayOffset = 0; $dayOffset < 7; $dayOffset++) {
                $date = $weekStart->copy()->addDays($dayOffset);
                $dateString = $date->toDateString();
                $isInRange = $dateString >= $firstDay->toDateString()
                    && $dateString <= $today->toDateString();

                if ($isInRange && $date->day === 1) {
                    $monthLabel = $date->format('M');
                }

                $days[] = [
                    'date' => $date,
                    'label' => $date->format('F j, Y'),
                    'isInRange' => $isInRange,
                    'isActive' => $isInRange && isset($activeDateLookup[$dateString]),
                ];
            }

            $activityWeeks[] = [
                'monthLabel' => $monthLabel,
                'days' => $days,
            ];
            $weekStart->addWeek();
        }

        $playerCreatedAt = $player->created_at;
        $accountCreatedAt = $player->account?->created_at;
        $accountAgeCreatedAt = match (true) {
            $playerCreatedAt === null => $accountCreatedAt,
            $accountCreatedAt === null => $playerCreatedAt,
            $accountCreatedAt->lessThan($playerCreatedAt) => $accountCreatedAt,
            default => $playerCreatedAt,
        };

        $gameModeBreakdown = $this->gameModeBreakdown($player);
        $favouriteGameMode = collect($gameModeBreakdown)
            ->filter(fn (array $gameMode): bool => $gameMode['seconds'] > 0)
            ->sortByDesc('seconds')
            ->first();
        $sessionCount = (int) $player->sessions;
        $deaths = (int) $player->deaths;
        $kills = (int) $player->player_kills + (int) $player->mob_kills;

        return view('front.pages.profile', [
            'player' => $player,
            'roles' => $player->account?->roles?->sortBy('name')->values() ?? collect(),
            'badges' => $player->account?->badges ?? collect(),
            'activityWeeks' => $activityWeeks,
            'activeDayCount' => $activeDates->count(),
            'accountAgeInDays' => $accountAgeCreatedAt?->diffInDays(now()),
            'accountAgeCreatedAt' => $accountAgeCreatedAt,
            'playTimeSeconds' => (int) $player->play_time,
            'playerStats' => [
                'sessions' => number_format((int) $player->sessions),
                'playTime' => number_format(intdiv((int) $player->play_time, 3600)).' hrs',
                'afkTime' => number_format(intdiv((int) $player->afk_time, 3600)).' hrs',
                'playerKills' => number_format((int) $player->player_kills),
                'mobKills' => number_format((int) $player->mob_kills),
                'deaths' => number_format((int) $player->deaths),
                'blocksPlaced' => number_format((int) $player->blocks_placed),
                'blocksDestroyed' => number_format((int) $player->blocks_destroyed),
                'blocksTravelled' => number_format((int) $player->blocks_travelled),
                'averageSession' => $sessionCount > 0
                    ? $this->formatDuration(intdiv((int) $player->play_time, $sessionCount))
                    : '—',
                'killDeathRatio' => number_format($kills / max(1, $deaths), 2),
                'favouriteGameMode' => $favouriteGameMode['label'] ?? '—',
            ],
            'gameModeBreakdown' => $gameModeBreakdown,
            'gameModeTotalSeconds' => array_sum(array_column($gameModeBreakdown, 'seconds')),
            'weekdayPlayTime' => $this->weekdayPlayTime($player, $firstDay, $today),
            'worldPlayTime' => $this->worldPlayTime($player),
        ]);
    }

    /**
     * Total time spent in each game mode across every world.
     *
     * @return list<array{key: string, label: string, seconds: int, percent: float}>
     */
    private function gameModeBreakdown(MinecraftPlayer $player): array
    {
        $gameModes = [
            'survival' => 'Survival',
            'creative' => 'Creative',
            'adventure' => 'Adventure',
            'spectator' => 'Spectator',
        ];

        $totals = MinecraftPlayerWorldTime::query()
            ->where('player_id', $player->id)
            ->selectRaw(collect($gameModes)
                ->keys()
                ->map(fn (string $gameMode): string => "COALESCE(SUM({$gameMode}_time), 0) as {$gameMode}")
                ->implode(', '))
            ->toBase()
            ->first();

        $secondsByGameMode = collect($gameModes)
            ->map(fn (string $label, string $gameMode): int => (int) ($totals->{$gameMode} ?? 0));
        $totalSeconds = $secondsByGameMode->sum();

        return $secondsByGameMode
            ->map(fn (int $seconds, string $gameMode): array => [
                'key' => $gameMode,
                'label' => $gameModes[$gameMode],
                'seconds' => $seconds,
                'percent' => $totalSeconds > 0 ? round($seconds / $totalSeconds * 100, 1) : 0.0,
            ])
            ->values()
            ->all();
    }

    /**
     * Session time per day of the week (Monday first) within the given date range.
     *
     * @return list<array{label: string, shortLabel: string, seconds: int, percentOfMax: float}>
     */
    private function weekdayPlayTime(MinecraftPlayer $player, Carbon $firstDay, Carbon $today): array
    {
        $secondsByWeekday = array_fill(1, 7, 0);

        MinecraftPlayerSession::query()
            ->where('player_id', $player->id)
            ->where('starts_at', '>=', $firstDay->toDateTimeString())
            ->where('starts_at', '<', $today->copy()->addDay()->toDateTimeString())
            ->whereNotNull('seconds')
            ->toBase()
            ->select(['starts_at', 'seconds'])
            ->orderBy('id')
            ->each(function (object $session) use (&$secondsByWeekday): void {
                $secondsByWeekday[Carbon::parse($session->starts_at)->dayOfWeekIso] += (int) $session->seconds;
            });

        $maxSeconds = max($secondsByWeekday);
        $weekStart = $today->copy()->startOfWeek(Carbon::MONDAY);

        return collect($secondsByWeekday)
            ->map(fn (int $seconds, int $weekday): array => [
                'label' => $weekStart->copy()->addDays($weekday - 1)->format('l'),
                'shortLabel' => $weekStart->copy()->addDays($weekday - 1)->format('D'),
                'seconds' => $seconds,
                'percentOfMax' => $maxSeconds > 0 ? round($seconds / $maxSeconds * 100, 1) : 0.0,
            ])
            ->values()
            ->all();
    }

    /**
     * Total time spent in each named world, longest first. Worlds that staff haven't named are combined
     * into a final "Other worlds" entry.
     *
     * @return list<array{label: string, isOther: bool, seconds: int, percent: float, percentOfMax: float}>
     */
    private function worldPlayTime(MinecraftPlayer $player): array
    {
        $worlds = MinecraftPlayerWorldTime::query()
            ->with('world')
            ->where('player_id', $player->id)
            ->get()
            ->groupBy(fn (MinecraftPlayerWorldTime $worldTime): string => $worldTime->world?->name ?? '')
            ->map(fn (Collection $worldTimes, string $name): array => [
                'label' => $name === '' ? 'Other worlds' : $name,
                'isOther' => $name === '',
                'seconds' => $worldTimes->sum(fn (MinecraftPlayerWorldTime $worldTime): int => $worldTime->survival_time
                    + $worldTime->creative_time
                    + $worldTime->adventure_time
                    + $worldTime->spectator_time),
            ])
            ->filter(fn (array $world): bool => $world['seconds'] > 0)
            ->sortBy([['isOther', 'asc'], ['seconds', 'desc']])
            ->values();
        $totalSeconds = $worlds->sum('seconds');
        $maxSeconds = $worlds->max('seconds');

        return $worlds
            ->map(fn (array $world): array => [
                ...$world,
                'percent' => round($world['seconds'] / $totalSeconds * 100, 1),
                'percentOfMax' => round($world['seconds'] / $maxSeconds * 100, 1),
            ])
            ->all();
    }

    private function formatDuration(int $seconds): string
    {
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        return match (true) {
            $hours > 0 => "{$hours}h {$minutes}m",
            $minutes > 0 => "{$minutes}m",
            default => "{$seconds}s",
        };
    }
}
