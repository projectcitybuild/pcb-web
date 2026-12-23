<?php

namespace App\Http\Controllers\Front;

use App\Domains\MinecraftStats\Data\LeaderboardPeriod;
use App\Domains\MinecraftStats\Data\LeaderboardStat;
use App\Domains\MinecraftStats\Queries\PlayerLeaderboardQuery;
use App\Http\Controllers\WebController;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

final class LeaderboardController extends WebController
{
    use PresentsPlayers;

    private const int LEADERBOARD_LIMIT = 50;

    public function __construct(
        private readonly PlayerLeaderboardQuery $playerLeaderboard,
    ) {}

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
     * @param  Collection<int, covariant array{player_id: int, value: int}>  $leaderboard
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
            $averageSessionSeconds = $this->playerLeaderboard->averageSessionSeconds($leaderboard->pluck('player_id'), $since);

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
     * @param  Collection<int, covariant array{player_id: int, value: int}>  $leaderboard
     * @return Collection<int, array{player_id: int, value: int, afk_time: string, active_time: string}>
     */
    private function withAfkTime(Collection $leaderboard): Collection
    {
        $afkSecondsByPlayer = $this->playerLeaderboard->afkSeconds($leaderboard->pluck('player_id'));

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
        return $this->playerLeaderboard
            ->top($stat, limit: self::LEADERBOARD_LIMIT, since: $since)
            ->map(fn (array $entry): array => [
                ...$entry,
                'formatted_value' => $stat->formatValue($entry['value']),
                'unit_label' => $stat->unitLabel($entry['value']),
                'player' => $this->presentPlayer($entry['player']),
            ]);
    }
}
