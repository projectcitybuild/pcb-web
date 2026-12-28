<?php

use App\Domains\Permissions\WebAnalyzePermission;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    // A Wednesday
    $this->travelTo('2026-07-15 12:00:00');

    $this->playerWithSessions = function (string $createdAt, array $startTimes, int $seconds = 600): MinecraftPlayer {
        $player = MinecraftPlayer::factory()->create(['created_at' => $createdAt]);
        foreach ($startTimes as $startsAt) {
            MinecraftPlayerSession::create([
                'player_id' => $player->id,
                'seconds' => $seconds,
                'starts_at' => $startsAt,
                'ends_at' => CarbonImmutable::parse($startsAt)->addSeconds($seconds),
            ]);
        }

        return $player;
    };
    $this->visitPage = fn (array $query = []) => $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_PLAYER_RETENTION, $query))
        ->assertOk();
});

it('is only for staff with the analyze permission', function (string $permission, int $status) {
    $staff = $this->createStaffAccountWithPermissions([$permission]);

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::ANALYZE_PLAYER_RETENTION))
        ->assertStatus($status);
})->with([
    'analyze permission' => [WebAnalyzePermission::VIEW->value, 200],
    'another permission' => [WebManagePermission::WORLDS_VIEW->value, 403],
]);

it('counts each player once per day, split into new and returning players', function () {
    ($this->playerWithSessions)('2026-07-13 10:00:00', ['2026-07-13 10:00:00', '2026-07-13 15:00:00', '2026-07-14 10:00:00']);
    ($this->playerWithSessions)('2025-01-01 00:00:00', ['2026-07-13 11:00:00']);

    ($this->visitPage)(['from' => '2026-07-13', 'to' => '2026-07-14'])->assertInertia(fn (Assert $page) => $page
        ->component('PlayerRetention/PlayerRetentionDashboard')
        ->where('interval', 'day')
        ->where('timeline', [
            ['start' => '2026-07-13', 'newPlayers' => 1, 'returningPlayers' => 1],
            ['start' => '2026-07-14', 'newPlayers' => 0, 'returningPlayers' => 1],
        ])
        ->where('current.dailyActive', 1.5)
        ->where('current.newPlayers', 1)
        ->where('current.returningPlayers', 1)
    );
});

it('counts a session past midnight on both days', function () {
    ($this->playerWithSessions)('2025-01-01 00:00:00', ['2026-07-13 23:55:00']);

    ($this->visitPage)(['from' => '2026-07-13', 'to' => '2026-07-14'])->assertInertia(fn (Assert $page) => $page
        ->where('timeline.0.returningPlayers', 1)
        ->where('timeline.1.returningPlayers', 1)
    );
});

it('counts an open session until the player was last seen', function () {
    MinecraftPlayerSession::create([
        'player_id' => MinecraftPlayer::factory()->create()->id,
        'starts_at' => '2026-07-13 23:00:00',
        'last_seen_at' => '2026-07-14 01:00:00',
    ]);

    ($this->visitPage)(['from' => '2026-07-13', 'to' => '2026-07-15'])->assertInertia(fn (Assert $page) => $page
        ->where('timeline', fn ($timeline): bool => collect($timeline)->pluck('returningPlayers')->all() === [1, 1, 0])
    );
});

it('compares the range with the days before it', function () {
    ($this->playerWithSessions)('2025-01-01 00:00:00', ['2026-07-14 10:00:00', '2026-07-11 10:00:00'], seconds: 300);
    ($this->playerWithSessions)('2025-01-01 00:00:00', ['2026-07-11 10:00:00'], seconds: 900);
    // Before both periods, but within 7 and 30 days of their ends.
    ($this->playerWithSessions)('2025-01-01 00:00:00', ['2026-07-09 10:00:00']);

    ($this->visitPage)(['from' => '2026-07-13', 'to' => '2026-07-14'])->assertInertia(fn (Assert $page) => $page
        ->where('current', [
            'dailyActive' => 0.5,
            'weeklyActive' => 3,
            'monthlyActive' => 3,
            'newPlayers' => 0,
            'returningPlayers' => 1,
            'medianSessionSeconds' => 300,
        ])
        ->where('previous', [
            'dailyActive' => 1,
            'weeklyActive' => 3,
            'monthlyActive' => 3,
            'newPlayers' => 0,
            'returningPlayers' => 2,
            'medianSessionSeconds' => 600,
        ])
    );
});

it('compares today with the same part of the day before', function () {
    ($this->playerWithSessions)('2025-01-01 00:00:00', ['2026-07-14 11:00:00'], seconds: 300);
    ($this->playerWithSessions)('2025-01-01 00:00:00', ['2026-07-14 13:00:00'], seconds: 900);
    ($this->playerWithSessions)('2026-07-14 13:00:00', ['2026-07-14 13:00:00'], seconds: 900);

    ($this->visitPage)(['from' => '2026-07-15', 'to' => '2026-07-15'])->assertInertia(fn (Assert $page) => $page
        ->where('previous', [
            'dailyActive' => 1,
            'weeklyActive' => 1,
            'monthlyActive' => 1,
            'newPlayers' => 0,
            'returningPlayers' => 1,
            'medianSessionSeconds' => 300,
        ])
    );
});

it('splits the players of the range by whether they have an account', function () {
    $link = fn (MinecraftPlayer $player): bool => $player->update(['account_id' => Account::factory()->create()->id]);
    $link(($this->playerWithSessions)('2025-01-01 00:00:00', ['2026-07-13 10:00:00', '2026-07-14 10:00:00']));
    ($this->playerWithSessions)('2025-01-01 00:00:00', ['2026-07-13 10:00:00']);
    ($this->playerWithSessions)('2026-07-14 10:00:00', ['2026-07-14 10:00:00']);
    // Before the range, but within the 30 days that the monthly players are counted for.
    $link(($this->playerWithSessions)('2025-01-01 00:00:00', ['2026-07-12 10:00:00']));

    ($this->visitPage)(['from' => '2026-07-13', 'to' => '2026-07-14'])->assertInertia(fn (Assert $page) => $page
        ->where('accounts', ['linked' => 1, 'notLinked' => 2])
    );
});

it('uses weeks for long ranges', function () {
    ($this->playerWithSessions)('2025-01-01 00:00:00', ['2026-07-13 10:00:00', '2026-07-14 10:00:00']);

    ($this->visitPage)(['from' => '2026-04-08', 'to' => '2026-07-14'])->assertInertia(fn (Assert $page) => $page
        ->where('interval', 'week')
        ->has('timeline', 14)
        ->where('timeline.13.returningPlayers', 1)
    );
});

it('counts the new players of a week who came back in each window', function () {
    // The week of 1 June, for which every window has passed.
    ($this->playerWithSessions)('2026-06-01 10:00:00', ['2026-06-01 10:00:00', '2026-06-02 10:00:00']);
    ($this->playerWithSessions)('2026-06-01 10:00:00', ['2026-06-01 10:00:00', '2026-06-08 10:00:00']);
    ($this->playerWithSessions)('2026-06-07 10:00:00', ['2026-06-07 10:00:00', '2026-06-07 18:00:00', '2026-07-13 10:00:00']);
    ($this->playerWithSessions)('2026-06-01 10:00:00', ['2026-06-01 10:00:00', '2026-06-30 10:00:00', '2026-07-08 10:00:00']);

    ($this->visitPage)()->assertInertia(fn (Assert $page) => $page
        ->has('cohorts', 12)
        ->where('cohorts.11.week', '2026-07-13')
        ->where('cohorts.5', ['week' => '2026-06-01', 'players' => 4, 'day1' => 2, 'day7' => 1, 'day30' => 1])
    );
});

it('counts a new player in the funnel for as long as they kept playing', function () {
    // The week of 1 June, for which every window has passed. Each player played last on a later step.
    ($this->playerWithSessions)('2026-06-01 10:00:00', ['2026-06-01 10:00:00', '2026-06-01 18:00:00']);
    ($this->playerWithSessions)('2026-06-01 10:00:00', ['2026-06-01 10:00:00', '2026-06-07 10:00:00']);
    ($this->playerWithSessions)('2026-06-01 10:00:00', ['2026-06-01 10:00:00', '2026-06-30 10:00:00']);
    ($this->playerWithSessions)('2026-06-01 10:00:00', ['2026-06-01 10:00:00', '2026-07-07 10:00:00']);
    // Came back only after the last window, which players who joined later have not had the time to do.
    ($this->playerWithSessions)('2026-06-01 10:00:00', ['2026-06-01 10:00:00', '2026-07-08 10:00:00']);

    ($this->visitPage)()->assertInertia(fn (Assert $page) => $page
        ->where('retentionFunnel', ['players' => 5, 'day1' => 3, 'day7' => 2, 'day30' => 1])
    );
});

it('leaves a week out of the funnel until every window has passed', function (string $today, int $players) {
    ($this->playerWithSessions)('2026-06-01 10:00:00', ['2026-06-01 10:00:00', '2026-06-02 10:00:00']);
    $this->travelTo($today);

    ($this->visitPage)()->assertInertia(fn (Assert $page) => $page->where('retentionFunnel.players', $players));
})->with([
    // Someone who joined on Sunday 7 June has until the end of 13 July.
    'last day of the last window' => ['2026-07-13 23:59:59', 0],
    'the day after' => ['2026-07-14 00:00:00', 1],
]);

it('does not report a window until it has passed for the whole week', function (string $today, ?int $returned) {
    ($this->playerWithSessions)('2026-06-01 10:00:00', ['2026-06-01 10:00:00', '2026-06-02 10:00:00']);
    $this->travelTo($today);

    ($this->visitPage)()->assertInertia(fn (Assert $page) => $page
        ->where('cohorts', fn ($cohorts): bool => collect($cohorts)->firstWhere('week', '2026-06-01')['day1'] === $returned)
    );
})->with([
    // Someone who joined on Sunday 7 June has until the end of 14 June to come back.
    'last day of the window' => ['2026-06-14 23:59:59', null],
    'the day after' => ['2026-06-15 00:00:00', 1],
]);

it('does not treat a player as new if their earlier sessions are unknown', function () {
    ($this->playerWithSessions)('2026-06-20 10:00:00', ['2026-07-14 10:00:00']);

    ($this->visitPage)()->assertInertia(fn (Assert $page) => $page
        ->where('current.newPlayers', 0)
        ->where('current.returningPlayers', 1)
        ->where('cohorts', fn ($cohorts): bool => collect($cohorts)->sum('players') === 0)
    );
});

it('lists the regulars who stopped playing', function () {
    $days = fn (array $daysOfJune): array => array_map(fn (int $day): string => sprintf('2026-06-%02d 10:00:00', $day), $daysOfJune);
    $lapsed = ($this->playerWithSessions)('2025-01-01 00:00:00', $days([3, 5, 7, 9, 30]));
    ($this->playerWithSessions)('2025-01-01 00:00:00', $days([3, 5, 7, 9]));
    ($this->playerWithSessions)('2025-01-01 00:00:00', [...$days([3, 5, 7, 9, 11]), '2026-07-01 00:00:00']);
    $banned = ($this->playerWithSessions)('2025-01-01 00:00:00', $days([3, 5, 7, 9, 11]));
    GamePlayerBan::factory()->for($banned, 'bannedPlayer')->bannedByConsole()->create();

    ($this->visitPage)()->assertInertia(fn (Assert $page) => $page
        ->where('lapsedRegulars', [
            'total' => 1,
            'players' => [[
                'id' => $lapsed->id,
                'name' => $lapsed->alias,
                'uuid' => $lapsed->uuid,
                'daysPlayed' => 5,
                'lastPlayedAt' => '2026-06-30T10:10:00+00:00',
            ]],
        ])
    );
});
