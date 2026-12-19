<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\WebController;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftVote;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class VoteController extends WebController
{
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
     *     voted_at: CarbonInterface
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
     * Ranks players by vote count. Players with the same number of votes
     * share a rank (e.g. 1, 2, 2, 4), and are ordered by who reached
     * that total first.
     *
     * @return Collection<int, array{
     *     rank: int,
     *     vote_count: int,
     *     player: array{name: string, uuid: string|null, avatar_url: string|null, profile_url: string|null}
     * }>
     */
    private function leaderboard(?CarbonInterface $since, int $limit, ?CarbonInterface $until = null): Collection
    {
        $totals = MinecraftVote::query()
            ->select('player_id')
            ->selectRaw('COUNT(*) as vote_count')
            ->selectRaw('MAX(voted_at) as last_voted_at')
            ->when($since !== null, fn (Builder $votes) => $votes->where('voted_at', '>=', $since))
            ->when($until !== null, fn (Builder $votes) => $votes->where('voted_at', '<', $until))
            ->groupBy('player_id')
            ->orderByDesc('vote_count')
            ->orderBy('last_voted_at')
            ->orderBy('player_id')
            ->limit($limit)
            ->with('player:id,uuid,alias')
            ->get();

        $rank = 0;
        $previousVoteCount = null;

        return $totals->values()->map(function (MinecraftVote $total, int $index) use (&$rank, &$previousVoteCount): array {
            $voteCount = (int) $total->getAttribute('vote_count');

            if ($voteCount !== $previousVoteCount) {
                $rank = $index + 1;
                $previousVoteCount = $voteCount;
            }

            return [
                'rank' => $rank,
                'vote_count' => $voteCount,
                'player' => $this->presentPlayer($total->player),
            ];
        });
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
                'monthly' => $this->standingFor($player, since: $monthStartsAt),
                'all_time' => $this->standingFor($player, since: null),
            ]);
    }

    /**
     * @return array{rank: int|null, vote_count: int}
     */
    private function standingFor(MinecraftPlayer $player, ?CarbonInterface $since): array
    {
        $votesInPeriod = fn () => MinecraftVote::query()
            ->when($since !== null, fn (Builder $votes) => $votes->where('voted_at', '>=', $since));

        $voteCount = $votesInPeriod()->where('player_id', $player->id)->count();

        if ($voteCount === 0) {
            return ['rank' => null, 'vote_count' => 0];
        }

        $playersWithMoreVotes = DB::query()
            ->fromSub(
                $votesInPeriod()
                    ->select('player_id')
                    ->groupBy('player_id')
                    ->havingRaw('COUNT(*) > ?', [$voteCount]),
                'players_ahead',
            )
            ->count();

        return ['rank' => $playersWithMoreVotes + 1, 'vote_count' => $voteCount];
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
