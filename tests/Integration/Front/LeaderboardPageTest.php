<?php

namespace Tests\Integration\Front;

use App\Domains\MinecraftStats\Data\LeaderboardPeriod;
use App\Domains\MinecraftStats\Data\LeaderboardStat;
use App\Http\Routes\RoutesWebFront;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;
use Illuminate\Support\Collection;

/**
 * @param  Collection<int, array{rank: int, value: int, player: array{name: string}}>  $leaderboard
 * @return list<array{int, string, int}>
 */
function leaderboardRows(Collection $leaderboard): array
{
    return $leaderboard
        ->map(fn (array $entry) => [$entry['rank'], $entry['player']['name'], $entry['value']])
        ->all();
}

/**
 * @param  list<array{label: string, formatted_value: string, unit_label: string|null}>  $summary
 * @return array<string, string>
 */
function summaryFigures(array $summary): array
{
    return collect($summary)
        ->mapWithKeys(fn (array $item) => [$item['label'] => trim($item['formatted_value'].' '.$item['unit_label'])])
        ->all();
}

it('ranks players by all-time playtime by default and is linked from the navigation', function () {
    MinecraftPlayer::factory()->create(['alias' => 'Casual', 'play_time' => 3_600]);
    MinecraftPlayer::factory()->create(['alias' => 'Veteran', 'play_time' => 90_000]);
    MinecraftPlayer::factory()->create(['alias' => 'NeverPlayed', 'play_time' => 0]);

    $response = $this->get(route(RoutesWebFront::FRONT_LEADERBOARDS));

    $response->assertOk()
        ->assertViewHas('stat', LeaderboardStat::PLAYTIME)
        ->assertViewHas('period', LeaderboardPeriod::ALL_TIME)
        ->assertViewHas('leaderboard', fn (Collection $leaderboard) => leaderboardRows($leaderboard) === [
            [1, 'Veteran', 90_000],
            [2, 'Casual', 3_600],
        ])
        ->assertSeeInOrder(['Veteran', '25.0', 'hours', 'Casual', '1.0', 'hours']);

    $this->get(route(RoutesWebFront::FRONT_HOME))
        ->assertOk()
        ->assertSee('href="'.route(RoutesWebFront::FRONT_LEADERBOARDS).'"', false);
});

it('ranks players by the selected stat', function (LeaderboardStat $stat) {
    $column = $stat->playerColumn();
    MinecraftPlayer::factory()->create(['alias' => 'RunnerUp', $column => 500]);
    MinecraftPlayer::factory()->create(['alias' => 'TopPlayer', $column => 9_000]);

    $response = $this->get(route(RoutesWebFront::FRONT_LEADERBOARDS, ['stat' => $stat->value]));

    $response->assertOk()
        ->assertViewHas('stat', $stat)
        ->assertViewHas('leaderboard', fn (Collection $leaderboard) => leaderboardRows($leaderboard) === [
            [1, 'TopPlayer', 9_000],
            [2, 'RunnerUp', 500],
        ])
        ->assertSeeInOrder(['TopPlayer', '9,000', 'blocks', 'RunnerUp', '500', 'blocks']);
})->with([
    'blocks placed' => [LeaderboardStat::BLOCKS_PLACED],
    'blocks destroyed' => [LeaderboardStat::BLOCKS_DESTROYED],
    'blocks travelled' => [LeaderboardStat::BLOCKS_TRAVELLED],
]);

it('shows each player\'s AFK time and active playtime on the all-time playtime leaderboard', function () {
    MinecraftPlayer::factory()->create(['alias' => 'Grinder', 'play_time' => 3_600_000, 'afk_time' => 558_000]);
    MinecraftPlayer::factory()->create(['alias' => 'Focused', 'play_time' => 36_000, 'afk_time' => 0]);
    MinecraftPlayer::factory()->create(['alias' => 'Idler', 'play_time' => 7_200, 'afk_time' => 9_000]);

    $response = $this->get(route(RoutesWebFront::FRONT_LEADERBOARDS));

    $response->assertOk()
        ->assertViewHas('leaderboard', fn (Collection $leaderboard) => $leaderboard
            ->map(fn (array $entry) => [$entry['player']['name'], $entry['afk_time'], $entry['active_time']])
            ->all() === [
                ['Grinder', '155 hours', '845 hours'],
                ['Focused', '0 hours', '10 hours'],
                ['Idler', '3 hours', '0 hours'],
            ])
        ->assertSeeInOrder(['AFK Time', 'Active Time', 'Grinder', '155 hours', '845 hours']);
});

it('hides AFK time outside the all-time playtime leaderboard', function (array $query) {
    MinecraftPlayer::factory()->create(['play_time' => 3_600, 'blocks_placed' => 100, 'afk_time' => 7_200]);

    $response = $this->get(route(RoutesWebFront::FRONT_LEADERBOARDS, $query));

    $response->assertOk()
        ->assertViewHas('showsAfkTime', false)
        ->assertDontSee('Active Time');
})->with([
    'a playtime window' => [['period' => '30d']],
    'a block stat' => [['stat' => 'blocks_placed']],
]);

it('gives tied players the same rank, ordered by who joined first', function () {
    MinecraftPlayer::factory()->create(['alias' => 'Leader', 'blocks_placed' => 300]);
    MinecraftPlayer::factory()->create(['alias' => 'Early', 'blocks_placed' => 200]);
    MinecraftPlayer::factory()->create(['alias' => 'Late', 'blocks_placed' => 200]);
    MinecraftPlayer::factory()->create(['alias' => 'Trailing', 'blocks_placed' => 100]);

    $response = $this->get(route(RoutesWebFront::FRONT_LEADERBOARDS, ['stat' => 'blocks_placed']));

    $response->assertOk()
        ->assertViewHas('leaderboard', fn (Collection $leaderboard) => leaderboardRows($leaderboard) === [
            [1, 'Leader', 300],
            [2, 'Early', 200],
            [2, 'Late', 200],
            [4, 'Trailing', 100],
        ]);
});

it('only lists the top 50 players', function () {
    MinecraftPlayer::factory()
        ->count(51)
        ->sequence(fn ($sequence) => ['play_time' => 1_000 + $sequence->index])
        ->create();

    $response = $this->get(route(RoutesWebFront::FRONT_LEADERBOARDS));

    $response->assertOk()
        ->assertViewHas('leaderboard', fn (Collection $leaderboard) => $leaderboard->count() === 50
            && $leaderboard->last()['value'] === 1_001)
        ->assertViewHas('summary', fn (array $summary) => summaryFigures($summary)['Combined total'] === '14.2 hours');
});

it('totals playtime from sessions that started within the selected period', function () {
    $this->travelTo('2026-12-20 12:00:00');
    $returning = MinecraftPlayer::factory()->create(['alias' => 'Returning', 'play_time' => 900_000]);
    $newcomer = MinecraftPlayer::factory()->create(['alias' => 'Newcomer', 'play_time' => 7_200]);
    $lapsed = MinecraftPlayer::factory()->create(['alias' => 'Lapsed', 'play_time' => 500_000]);
    MinecraftPlayerSession::create([
        'player_id' => $returning->id,
        'seconds' => 600,
        'starts_at' => '2026-12-13 12:00:00',
        'ends_at' => '2026-12-13 12:10:00',
    ]);
    MinecraftPlayerSession::create([
        'player_id' => $returning->id,
        'seconds' => 500_000,
        'starts_at' => '2026-12-13 11:59:59',
        'ends_at' => '2026-12-19 06:53:19',
    ]);
    MinecraftPlayerSession::create([
        'player_id' => $newcomer->id,
        'seconds' => 3_600,
        'starts_at' => '2026-12-18 09:00:00',
        'ends_at' => '2026-12-18 10:00:00',
    ]);
    MinecraftPlayerSession::create([
        'player_id' => $newcomer->id,
        'seconds' => 3_600,
        'starts_at' => '2026-12-19 09:00:00',
        'ends_at' => '2026-12-19 10:00:00',
    ]);
    MinecraftPlayerSession::create([
        'player_id' => $lapsed->id,
        'seconds' => 500_000,
        'starts_at' => '2026-11-01 00:00:00',
        'ends_at' => '2026-11-06 18:53:20',
    ]);

    $response = $this->get(route(RoutesWebFront::FRONT_LEADERBOARDS, ['period' => '7d']));

    $response->assertOk()
        ->assertViewHas('period', LeaderboardPeriod::LAST_7_DAYS)
        ->assertViewHas('leaderboard', fn (Collection $leaderboard) => leaderboardRows($leaderboard) === [
            [1, 'Newcomer', 7_200],
            [2, 'Returning', 600],
        ])
        ->assertViewHas('summary', fn (array $summary) => summaryFigures($summary) === [
            'Combined total' => '2.2 hours',
            'Average' => '1.1 hours',
            'Median' => '1.1 hours',
            'Top 10 share' => '100%',
            "Leader's lead" => '1.8 hours',
            'Average session' => '43 min',
        ]);
});

it('summarises the players listed on the leaderboard', function () {
    MinecraftPlayer::factory()
        ->count(11)
        ->sequence(fn ($sequence) => ['blocks_destroyed' => ($sequence->index + 1) * 100])
        ->create();

    $response = $this->get(route(RoutesWebFront::FRONT_LEADERBOARDS, ['stat' => 'blocks_destroyed']));

    $response->assertOk()
        ->assertViewHas('summary', fn (array $summary) => summaryFigures($summary) === [
            'Combined total' => '6,600 blocks',
            'Average' => '600 blocks',
            'Median' => '600 blocks',
            'Top 10 share' => '98%',
            "Leader's lead" => '100 blocks',
        ])
        ->assertSee('At a Glance');
});

it('shows all-time totals for stats that are not tracked over time', function () {
    $this->travelTo('2026-12-20 12:00:00');
    MinecraftPlayer::factory()->create(['alias' => 'Builder', 'blocks_placed' => 4_000]);

    $response = $this->get(route(RoutesWebFront::FRONT_LEADERBOARDS, ['stat' => 'blocks_placed', 'period' => '7d']));

    $response->assertOk()
        ->assertViewHas('period', LeaderboardPeriod::ALL_TIME)
        ->assertViewHas('leaderboard', fn (Collection $leaderboard) => leaderboardRows($leaderboard) === [
            [1, 'Builder', 4_000],
        ])
        ->assertSee('This stat is only tracked as an all-time total.');
});

it('falls back to all-time playtime for an unknown stat or period', function () {
    $response = $this->get(route(RoutesWebFront::FRONT_LEADERBOARDS, ['stat' => 'deaths', 'period' => 'forever']));

    $response->assertOk()
        ->assertViewHas('stat', LeaderboardStat::PLAYTIME)
        ->assertViewHas('period', LeaderboardPeriod::ALL_TIME);
});
