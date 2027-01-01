<?php

namespace Tests\Integration\Http\Controllers\Front;

use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftVote;
use Illuminate\Support\Collection;

it('lists the voting sites with how often a player can vote', function () {
    config(['voting.sites' => [
        ['name' => 'Daily List', 'url' => 'https://daily.example/vote', 'cooldown_hours' => 24],
        ['name' => 'Frequent List', 'url' => 'https://frequent.example/vote', 'cooldown_hours' => 8],
    ]]);

    $this->get(route(RoutesWebFront::FRONT_VOTE))
        ->assertOk()
        ->assertSeeInOrder([
            'https://daily.example/vote', 'Daily List', 'Every 24 hours',
            'https://frequent.example/vote', 'Frequent List', 'Every 8 hours',
        ]);
});

it('shows recent votes with the player and the site they voted on', function () {
    $this->travelTo('2026-12-20 12:00:00');
    $player = MinecraftPlayer::factory()->create(['alias' => 'RecentVoter']);
    MinecraftVote::factory()->for($player, 'player')->create([
        'service_name' => 'PlanetMinecraft',
        'voted_at' => '2026-12-20 11:00:00',
    ]);

    $response = $this->get(route(RoutesWebFront::FRONT_VOTE));

    $response->assertOk()
        ->assertSeeInOrder(['Recent Votes', 'RecentVoter', 'voted on PlanetMinecraft']);
});

it('shows the time left to vote this month', function () {
    $this->travelTo('2026-12-20 12:30:00');

    $response = $this->get(route(RoutesWebFront::FRONT_VOTE));

    $response->assertOk()
        ->assertSee('December voting closes in')
        ->assertSee('11 days, 11 hours, 29 minutes')
        ->assertSeeInOrder([
            'data-vote-clock-unit="days">11<',
            'data-vote-clock-unit="hours">11<',
            'data-vote-clock-unit="minutes">29<',
            'data-vote-clock-unit="seconds">59<',
        ], false);
});

it('ranks monthly voters using only votes from the current month', function () {
    $this->travelTo('2026-12-20 12:00:00');
    $veteran = MinecraftPlayer::factory()->create(['alias' => 'Veteran']);
    $regular = MinecraftPlayer::factory()->create(['alias' => 'Regular']);
    MinecraftVote::factory()->count(5)->for($veteran, 'player')->create(['voted_at' => '2026-11-30 23:59:59']);
    MinecraftVote::factory()->for($veteran, 'player')->create(['voted_at' => '2026-12-01 00:00:00']);
    MinecraftVote::factory()->count(2)->for($regular, 'player')->create(['voted_at' => '2026-12-10 00:00:00']);

    $response = $this->get(route(RoutesWebFront::FRONT_VOTE));

    $response->assertOk()
        ->assertViewHas('monthlyLeaderboard', fn (Collection $leaderboard) => $leaderboard
            ->map(fn (array $entry) => [$entry['rank'], $entry['player']['name'], $entry['vote_count']])
            ->all() === [[1, 'Regular', 2], [2, 'Veteran', 1]])
        ->assertViewHas('allTimeLeaderboard', fn (Collection $leaderboard) => $leaderboard
            ->map(fn (array $entry) => [$entry['rank'], $entry['player']['name'], $entry['vote_count']])
            ->all() === [[1, 'Veteran', 6], [2, 'Regular', 2]]);
});

it('gives tied voters the same rank, ordered by who reached the total first', function () {
    $this->travelTo('2026-12-20 12:00:00');
    $leader = MinecraftPlayer::factory()->create(['alias' => 'Leader']);
    $early = MinecraftPlayer::factory()->create(['alias' => 'Early']);
    $late = MinecraftPlayer::factory()->create(['alias' => 'Late']);
    $trailing = MinecraftPlayer::factory()->create(['alias' => 'Trailing']);
    MinecraftVote::factory()->count(3)->for($leader, 'player')->create(['voted_at' => '2026-12-02 00:00:00']);
    MinecraftVote::factory()->count(2)->for($late, 'player')->create(['voted_at' => '2026-12-15 00:00:00']);
    MinecraftVote::factory()->count(2)->for($early, 'player')->create(['voted_at' => '2026-12-05 00:00:00']);
    MinecraftVote::factory()->for($trailing, 'player')->create(['voted_at' => '2026-12-03 00:00:00']);

    $response = $this->get(route(RoutesWebFront::FRONT_VOTE));

    $response->assertOk()
        ->assertViewHas('monthlyLeaderboard', fn (Collection $leaderboard) => $leaderboard
            ->map(fn (array $entry) => [$entry['rank'], $entry['player']['name']])
            ->all() === [[1, 'Leader'], [2, 'Early'], [2, 'Late'], [4, 'Trailing']])
        ->assertViewHas('monthlyPodium', fn (Collection $podium) => $podium
            ->pluck('player.name')
            ->all() === ['Leader', 'Early', 'Late'])
        ->assertSee('<a href="'.route(RoutesWebFront::FRONT_PROFILE_SHOW, $leader->uuid).'" class="vote-podium__player">', false);
});

it('shows the top voters of each of the past 6 months', function () {
    $this->travelTo('2026-12-20 12:00:00');
    $champion = MinecraftPlayer::factory()->create(['alias' => 'Champion']);
    $runnerUp = MinecraftPlayer::factory()->create(['alias' => 'RunnerUp']);
    $octoberVoter = MinecraftPlayer::factory()->create(['alias' => 'OctoberVoter']);
    $outsider = MinecraftPlayer::factory()->create(['alias' => 'Outsider']);
    MinecraftVote::factory()->count(3)->for($champion, 'player')->create(['voted_at' => '2026-11-01 00:00:00']);
    MinecraftVote::factory()->count(2)->for($runnerUp, 'player')->create(['voted_at' => '2026-11-30 23:59:59']);
    MinecraftVote::factory()->for($octoberVoter, 'player')->create(['voted_at' => '2026-10-31 23:59:59']);
    MinecraftVote::factory()->count(5)->for($outsider, 'player')->create(['voted_at' => '2026-05-31 23:59:59']);
    MinecraftVote::factory()->count(5)->for($outsider, 'player')->create(['voted_at' => '2026-12-01 00:00:00']);

    $response = $this->get(route(RoutesWebFront::FRONT_VOTE));

    $response->assertOk()
        ->assertSeeInOrder(['Past Champions', 'November 2026', 'Champion', 'June 2026', 'No votes this month'])
        ->assertViewHas('pastMonthChampions', fn (Collection $months) => $months
            ->map(fn (array $month) => [
                $month['month'],
                $month['champions']
                    ->map(fn (array $entry) => [$entry['rank'], $entry['player']['name'], $entry['vote_count']])
                    ->all(),
            ])
            ->all() === [
                ['November 2026', [[1, 'Champion', 3], [2, 'RunnerUp', 2]]],
                ['October 2026', [[1, 'OctoberVoter', 1]]],
                ['September 2026', []],
                ['August 2026', []],
                ['July 2026', []],
                ['June 2026', []],
            ]);
});

it('prompts guests to log in to see their vote rank', function () {
    $this->get(route(RoutesWebFront::FRONT_VOTE))
        ->assertOk()
        ->assertSee('to see your vote rank')
        ->assertSee(route(RoutesWebFront::FRONT_LOGIN), false);
});

it('shows a logged in player their own vote rank and vote counts', function () {
    $this->travelTo('2026-12-20 12:00:00');
    $account = Account::factory()->create();
    $viewer = MinecraftPlayer::factory()->for($account)->create(['alias' => 'Viewer']);
    $rival = MinecraftPlayer::factory()->create();
    MinecraftVote::factory()->count(4)->for($rival, 'player')->create(['voted_at' => '2026-12-05 00:00:00']);
    MinecraftVote::factory()->count(3)->for($viewer, 'player')->create(['voted_at' => '2026-11-05 00:00:00']);
    MinecraftVote::factory()->count(2)->for($viewer, 'player')->create(['voted_at' => '2026-12-06 00:00:00']);

    $response = $this->actingAs($account)->get(route(RoutesWebFront::FRONT_VOTE));

    $response->assertOk()
        ->assertViewHas('viewerStandings', fn (Collection $standings) => $standings->sole()['monthly'] === ['rank' => 2, 'vote_count' => 2]
            && $standings->sole()['all_time'] === ['rank' => 1, 'vote_count' => 5])
        ->assertDontSee('to see your vote rank');
});

it('shows a logged in player without votes as unranked', function () {
    $account = Account::factory()->create();
    MinecraftPlayer::factory()->for($account)->create();

    $response = $this->actingAs($account)->get(route(RoutesWebFront::FRONT_VOTE));

    $response->assertOk()
        ->assertSee('Unranked');
});

it('tells a logged in user without a linked Minecraft account why they have no rank', function () {
    $this->actingAs(Account::factory()->create());

    $response = $this->get(route(RoutesWebFront::FRONT_VOTE));

    $response->assertOk()
        ->assertSee("isn't linked to a Minecraft account", false);
});
