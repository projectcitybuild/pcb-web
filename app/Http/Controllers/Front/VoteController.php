<?php

namespace App\Http\Controllers\Front;

use App\Domains\MinecraftStats\Queries\VoteLeaderboardQuery;
use App\Http\Controllers\WebController;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftVote;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

final class VoteController extends WebController
{
    use PresentsPlayers;

    public function __construct(
        private readonly VoteLeaderboardQuery $voteLeaderboard,
    ) {}

    public function index(Request $request): View
    {
        $now = now();
        $monthStartsAt = $now->copy()->startOfMonth();
        $monthEndsAt = $now->copy()->endOfMonth();
        $leaderboardLimit = (int) config('voting.leaderboard_limit');

        $monthlyLeaderboard = $this->leaderboard(since: $monthStartsAt, limit: $leaderboardLimit);

        return view('front.pages.vote', [
            'voteSites' => config('voting.sites'),
            'recentVotes' => $this->recentVotes(limit: (int) config('voting.recent_votes_limit')),
            'monthlyLeaderboard' => $monthlyLeaderboard,
            'allTimeLeaderboard' => $this->leaderboard(since: null, limit: $leaderboardLimit),
            'monthlyPodium' => $monthlyLeaderboard->take(3)->values(),
            'monthlyVoteTotal' => MinecraftVote::query()->where('voted_at', '>=', $monthStartsAt)->count(),
            'monthName' => $monthStartsAt->format('F'),
            'pastMonthChampions' => $this->pastMonthChampions(before: $monthStartsAt, months: 6),
            'monthEndsAt' => $monthEndsAt,
            'monthTimeRemaining' => $this->formatTimeRemaining($now, $monthEndsAt),
            'monthClock' => $this->clockUnits($now, $monthEndsAt),
            'viewerStandings' => $this->viewerStandings($request->user(), $monthStartsAt),
        ]);
    }

    /**
     * @return Collection<int, array{
     *     player: array{name: string, uuid: string|null, avatar_url: string|null, profile_url: string|null},
     *     service_name: string,
     *     voted_at: Carbon
     * }>
     */
    private function recentVotes(int $limit): Collection
    {
        return MinecraftVote::query()
            ->with('player:id,uuid,alias')
            ->latest('voted_at')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (MinecraftVote $vote): array => [
                'player' => $this->presentPlayer($vote->player),
                'service_name' => $vote->service_name,
                'voted_at' => $vote->voted_at,
            ]);
    }

    /**
     * @return Collection<int, array{
     *     rank: int,
     *     vote_count: int,
     *     player: array{name: string, uuid: string|null, avatar_url: string|null, profile_url: string|null}
     * }>
     */
    private function leaderboard(?CarbonInterface $since, int $limit, ?CarbonInterface $until = null): Collection
    {
        return $this->voteLeaderboard
            ->top(limit: $limit, since: $since, until: $until)
            ->map(fn (array $entry): array => [...$entry, 'player' => $this->presentPlayer($entry['player'])]);
    }

    /**
     * The top 3 voters of each of the given number of months before the given
     * month, most recent month first.
     *
     * @return Collection<int, array{
     *     month: string,
     *     champions: Collection<int, array{
     *         rank: int,
     *         vote_count: int,
     *         player: array{name: string, uuid: string|null, avatar_url: string|null, profile_url: string|null}
     *     }>
     * }>
     */
    private function pastMonthChampions(CarbonInterface $before, int $months): Collection
    {
        return collect(range(1, $months))->map(function (int $monthsAgo) use ($before): array {
            $startsAt = $before->copy()->subMonthsNoOverflow($monthsAgo);

            return [
                'month' => $startsAt->format('F Y'),
                'champions' => $this->leaderboard(
                    since: $startsAt,
                    until: $startsAt->copy()->addMonthNoOverflow(),
                    limit: 3,
                ),
            ];
        });
    }

    /**
     * @return Collection<int, array{
     *     player: array{name: string, uuid: string|null, avatar_url: string|null, profile_url: string|null},
     *     monthly: array{rank: int|null, vote_count: int},
     *     all_time: array{rank: int|null, vote_count: int}
     * }>|null
     */
    private function viewerStandings(?Account $account, CarbonInterface $monthStartsAt): ?Collection
    {
        if ($account === null) {
            return null;
        }

        return $account->minecraftAccount()
            ->get(['id', 'uuid', 'alias'])
            ->map(fn (MinecraftPlayer $player): array => [
                'player' => $this->presentPlayer($player),
                'monthly' => $this->voteLeaderboard->standingFor($player, since: $monthStartsAt),
                'all_time' => $this->voteLeaderboard->standingFor($player),
            ]);
    }

    /**
     * @return array{days: string, hours: string, minutes: string, seconds: string}
     */
    private function clockUnits(CarbonInterface $now, CarbonInterface $endsAt): array
    {
        $remaining = $now->diff($endsAt);

        return [
            'days' => str_pad((string) $remaining->days, 2, '0', STR_PAD_LEFT),
            'hours' => str_pad((string) $remaining->h, 2, '0', STR_PAD_LEFT),
            'minutes' => str_pad((string) $remaining->i, 2, '0', STR_PAD_LEFT),
            'seconds' => str_pad((string) $remaining->s, 2, '0', STR_PAD_LEFT),
        ];
    }

    private function formatTimeRemaining(CarbonInterface $now, CarbonInterface $endsAt): string
    {
        $remaining = $now->diff($endsAt);
        $days = (int) $remaining->days;

        return sprintf(
            '%d %s, %d %s, %d %s',
            $days,
            str('day')->plural($days),
            $remaining->h,
            str('hour')->plural($remaining->h),
            $remaining->i,
            str('minute')->plural($remaining->i),
        );
    }
}
