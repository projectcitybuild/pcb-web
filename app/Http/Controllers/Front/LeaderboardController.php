<?php

namespace App\Http\Controllers\Front;

use App\Domains\MinecraftStats\Data\LeaderboardPeriod;
use App\Domains\MinecraftStats\Data\LeaderboardStat;
use App\Http\Controllers\WebController;
use App\Http\Routes\RoutesWebFront;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

final class LeaderboardController extends WebController
{
    private const int LEADERBOARD_LIMIT = 50;

    public function index(Request $request): View
    {
        $stat = LeaderboardStat::tryFrom((string) $request->query('stat')) ?? LeaderboardStat::PLAYTIME;

        $period = $stat->supportsPeriods()
            ? LeaderboardPeriod::tryFrom((string) $request->query('period')) ?? LeaderboardPeriod::ALL_TIME
            : LeaderboardPeriod::ALL_TIME;

        $since = $period->startsAt(now());
        $leaderboard = $this->leaderboard($stat, $since);

        // AFK time is only stored as an all-time total, so it is only comparable to all-time playtime
        $showsAfkTime = $stat === LeaderboardStat::PLAYTIME && $since === null;

        return view('front.pages.leaderboard', [
            'stat' => $stat,
            'period' => $period,
            'stats' => LeaderboardStat::cases(),
            'periods' => LeaderboardPeriod::cases(),
            'leaderboard' => $showsAfkTime ? $this->withAfkTime($leaderboard) : $leaderboard,
            'showsAfkTime' => $showsAfkTime,
            'summary' => $this->summary($stat, $since, $leaderboard),
        ]);
    }

    /**
     * Headline figures for the players listed on the leaderboard.
     *
     * @param  Collection<int, array{player_id: int, value: int}>  $leaderboard
     * @return list<array{label: string, formatted_value: string, unit_label: string|null, percent: int|null}>
     */
    private function summary(LeaderboardStat $stat, ?CarbonInterface $since, Collection $leaderboard): array
    {
        $values = $leaderboard->pluck('value');
        $total = (int) $values->sum();
        $average = $values->isEmpty() ? 0 : intdiv($total, $values->count());
        $median = (int) round($values->median() ?? 0);
        $topTenShare = $total === 0 ? 0 : (int) round($values->take(10)->sum() / $total * 100);
        $leadersLead = $values->count() < 2 ? 0 : $values[0] - $values[1];

        $summary = [
            $this->summaryItem('Combined total', $stat->formatValue($total), $stat->unitLabel($total)),
            $this->summaryItem('Average', $stat->formatValue($average), $stat->unitLabel($average)),
            $this->summaryItem('Median', $stat->formatValue($median), $stat->unitLabel($median)),
            $this->summaryItem('Top 10 share', $topTenShare.'%', percent: $topTenShare),
            $this->summaryItem("Leader's lead", $stat->formatValue($leadersLead), $stat->unitLabel($leadersLead)),
        ];

        if ($stat === LeaderboardStat::PLAYTIME) {
            $averageSessionSeconds = (float) MinecraftPlayerSession::query()
                ->whereIn('player_id', $leaderboard->pluck('player_id'))
                ->when($since !== null, fn (Builder $sessions) => $sessions->where('starts_at', '>=', $since))
                ->avg('seconds');

            $summary[] = $this->summaryItem('Average session', number_format((int) round($averageSessionSeconds / 60)), 'min');
        }

        return $summary;
    }

    /**
     * @return array{label: string, formatted_value: string, unit_label: string|null, percent: int|null}
     */
    private function summaryItem(string $label, string $formattedValue, ?string $unitLabel = null, ?int $percent = null): array
    {
        return [
            'label' => $label,
            'formatted_value' => $formattedValue,
            'unit_label' => $unitLabel,
            'percent' => $percent,
        ];
    }

    /**
     * Adds each player's all-time AFK time, and their active playtime (playtime minus AFK time).
     *
     * @param  Collection<int, array{player_id: int, value: int}>  $leaderboard
     * @return Collection<int, array{player_id: int, value: int, afk_time: string, active_time: string}>
     */
    private function withAfkTime(Collection $leaderboard): Collection
    {
        $afkSecondsByPlayer = MinecraftPlayer::query()
            ->whereIn('id', $leaderboard->pluck('player_id'))
            ->pluck('afk_time', 'id');

        return $leaderboard->map(function (array $entry) use ($afkSecondsByPlayer): array {
            $afkSeconds = (int) ($afkSecondsByPlayer[$entry['player_id']] ?? 0);
            $activeSeconds = max(0, $entry['value'] - $afkSeconds);

            return [
                ...$entry,
                'afk_time' => $this->formatWholeHours($afkSeconds),
                'active_time' => $this->formatWholeHours($activeSeconds),
            ];
        });
    }

    private function formatWholeHours(int $seconds): string
    {
        $hours = (int) round($seconds / 3600);

        return number_format($hours).' '.str('hour')->plural($hours);
    }

    /**
     * Ranks players by the given stat. Players with the same total share a
     * rank (e.g. 1, 2, 2, 4), and are ordered by who joined first.
     *
     * @return Collection<int, array{
     *     rank: int,
     *     player_id: int,
     *     value: int,
     *     formatted_value: string,
     *     unit_label: string,
     *     player: array{name: string, uuid: string|null, avatar_url: string|null, profile_url: string|null}
     * }>
     */
    private function leaderboard(LeaderboardStat $stat, ?CarbonInterface $since): Collection
    {
        $totals = $since === null
            ? $this->allTimeTotals($stat)
            : $this->playtimeTotalsSince($since);

        $rank = 0;
        $previousValue = null;

        return $totals->values()->map(function (array $total, int $index) use ($stat, &$rank, &$previousValue): array {
            if ($total['value'] !== $previousValue) {
                $rank = $index + 1;
                $previousValue = $total['value'];
            }

            return [
                'rank' => $rank,
                'player_id' => $total['player_id'],
                'value' => $total['value'],
                'formatted_value' => $stat->formatValue($total['value']),
                'unit_label' => $stat->unitLabel($total['value']),
                'player' => $this->presentPlayer($total['player']),
            ];
        });
    }

    /**
     * @return Collection<int, array{player_id: int, value: int, player: MinecraftPlayer}>
     */
    private function allTimeTotals(LeaderboardStat $stat): Collection
    {
        $column = $stat->playerColumn();

        return MinecraftPlayer::query()
            ->select(['id', 'uuid', 'alias', $column])
            ->where($column, '>', 0)
            ->orderByDesc($column)
            ->orderBy('id')
            ->limit(self::LEADERBOARD_LIMIT)
            ->get()
            ->map(fn (MinecraftPlayer $player): array => [
                'player_id' => $player->id,
                'value' => (int) $player->getAttribute($column),
                'player' => $player,
            ]);
    }

    /**
     * Totals the length of each player's sessions that started within the window.
     *
     * @return Collection<int, array{player_id: int, value: int, player: MinecraftPlayer|null}>
     */
    private function playtimeTotalsSince(CarbonInterface $since): Collection
    {
        return MinecraftPlayerSession::query()
            ->select('player_id')
            ->selectRaw('SUM(seconds) as total_seconds')
            ->where('starts_at', '>=', $since)
            ->groupBy('player_id')
            ->orderByDesc('total_seconds')
            ->orderBy('player_id')
            ->limit(self::LEADERBOARD_LIMIT)
            ->with('player:id,uuid,alias')
            ->get()
            ->map(fn (MinecraftPlayerSession $total): array => [
                'player_id' => (int) $total->player_id,
                'value' => (int) $total->getAttribute('total_seconds'),
                'player' => $total->player,
            ]);
    }

    /**
     * @return array{name: string, uuid: string|null, avatar_url: string|null, profile_url: string|null}
     */
    private function presentPlayer(?MinecraftPlayer $player): array
    {
        $uuid = $player?->uuid;

        return [
            'name' => $player?->alias ?? 'Unknown player',
            'uuid' => $uuid,
            'avatar_url' => $uuid === null ? null : "https://minotar.net/helm/{$uuid}/64",
            'profile_url' => $uuid === null ? null : route(RoutesWebFront::FRONT_PROFILE_SHOW, $uuid),
        ];
    }
}
