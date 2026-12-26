<?php

namespace App\Domains\MinecraftPlayers\Queries;

use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;
use App\Models\MinecraftPlayerWorldTime;
use Carbon\Carbon;
use Illuminate\Support\Collection;

final class PlayerProfileStatsQuery
{
    /**
     * The dates within the given date range on which the player started a session.
     *
     * @return Collection<int, string> Dates as `Y-m-d`
     */
    public function activeDates(MinecraftPlayer $player, Carbon $firstDay, Carbon $today): Collection
    {
        return MinecraftPlayerSession::query()
            ->where('player_id', $player->id)
            ->where('starts_at', '>=', $firstDay->toDateTimeString())
            ->where('starts_at', '<', $today->copy()->addDay()->toDateTimeString())
            ->selectRaw('DATE(starts_at) as session_date')
            ->distinct()
            ->pluck('session_date');
    }

    /**
     * Total time spent in each game mode across every world.
     *
     * @return list<array{key: string, label: string, seconds: int, percent: float}>
     */
    public function gameModeBreakdown(MinecraftPlayer $player): array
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
    public function weekdayPlayTime(MinecraftPlayer $player, Carbon $firstDay, Carbon $today): array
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
     * Total time spent in each named world, longest first. Worlds that still have a placeholder name are combined
     * into a final "Other worlds" entry.
     *
     * @return list<array{label: string, isOther: bool, seconds: int, percent: float, percentOfMax: float}>
     */
    public function worldPlayTime(MinecraftPlayer $player): array
    {
        $worlds = MinecraftPlayerWorldTime::query()
            ->with('world')
            ->where('player_id', $player->id)
            ->get()
            ->groupBy(fn (MinecraftPlayerWorldTime $worldTime): string => $worldTime->world->hasPlaceholderName()
                ? ''
                : $worldTime->world->name)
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
}
