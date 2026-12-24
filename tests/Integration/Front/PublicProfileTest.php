<?php

use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\Badge;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;
use App\Models\MinecraftPlayerWorldTime;
use App\Models\MinecraftWorld;
use App\Models\Role;
use Carbon\Carbon;

test('public player profile shows session days, roles, visible badges, stats, account age, and skin preview', function () {
    $this->travelTo('2026-05-10 12:00:00');

    $account = Account::factory()->create();
    $role = Role::factory()->create([
        'name' => 'architect',
        'alias' => 'Architect',
    ]);
    $account->roles()->attach($role);
    $visibleBadge = Badge::factory()->create([
        'display_name' => 'Community Builder',
        'unicode_icon' => '★',
        'list_hidden' => false,
    ]);
    $hiddenBadge = Badge::factory()->create([
        'display_name' => 'Secret Achievement',
        'list_hidden' => true,
    ]);
    $account->badges()->attach([$visibleBadge->id, $hiddenBadge->id]);

    $player = MinecraftPlayer::factory()->for($account)->create([
        'alias' => 'ExamplePlayer',
        'nickname' => 'The Builder',
        'sessions' => 42,
        'play_time' => 360_000,
        'afk_time' => 7_200,
        'player_kills' => 14,
        'mob_kills' => 55,
        'deaths' => 21,
        'blocks_placed' => 1_234,
        'blocks_destroyed' => 567,
        'blocks_travelled' => 89_000,
        'created_at' => '2018-01-01 12:00:00',
        'last_connected_at' => '2026-05-07 12:00:00',
    ]);

    MinecraftPlayerSession::query()->create([
        'player_id' => $player->id,
        'seconds' => 600,
        'starts_at' => '2026-05-09 08:00:00',
        'ends_at' => '2026-05-09 08:10:00',
    ]);
    MinecraftPlayerSession::query()->create([
        'player_id' => $player->id,
        'seconds' => 600,
        'starts_at' => '2026-05-09 17:00:00',
        'ends_at' => '2026-05-09 17:10:00',
    ]);

    $response = $this->get(route(RoutesWebFront::FRONT_PROFILE_SHOW, $player->uuid));

    $response->assertOk()
        ->assertSee('ExamplePlayer')
        ->assertSee('The Builder')
        ->assertSee('Architect')
        ->assertSee('Community Builder')
        ->assertDontSee('Secret Achievement')
        ->assertSee('https://minotar.net/helm/'.$player->uuid.'/100.png')
        ->assertSee('data-skin-url="https://minotar.net/skin/'.$player->uuid.'"', false)
        ->assertSee('aria-label="1 day with recorded sessions in the past year"', false)
        ->assertSee('3,051')
        ->assertSee('(3 days ago)')
        ->assertSee('Player kills')
        ->assertSee('Mob kills')
        ->assertSee('Deaths')
        ->assertSee('1,234')
        ->assertDontSee($account->email);

    expect(substr_count($response->getContent(), 'data-session-active'))->toBe(1);
});

test('public player profile is available without a linked account', function () {
    $player = MinecraftPlayer::factory()->create([
        'account_id' => null,
        'alias' => 'UnlinkedPlayer',
    ]);

    $this->get(route(RoutesWebFront::FRONT_PROFILE_SHOW, $player->uuid))
        ->assertOk()
        ->assertSee('UnlinkedPlayer')
        ->assertSee('Guest')
        ->assertSee('No public badges yet.');
});

test('public player profile uses the older linked account creation date for age', function () {
    $this->travelTo('2026-05-10 12:00:00');

    $account = Account::factory()->create([
        'created_at' => '2010-01-01 12:00:00',
    ]);
    $player = MinecraftPlayer::factory()->for($account)->create([
        'created_at' => '2018-01-01 12:00:00',
    ]);

    $this->get(route(RoutesWebFront::FRONT_PROFILE_SHOW, $player->uuid))
        ->assertOk()
        ->assertSee('January 1, 2010');
});

test('public player profile features total playtime with its tier and progress', function () {
    $player = MinecraftPlayer::factory()->create([
        'play_time' => (120 * 3600) + 1800,
    ]);

    $this->get(route(RoutesWebFront::FRONT_PROFILE_SHOW, $player->uuid))
        ->assertOk()
        ->assertSee('data-tier="adventurer"', false)
        ->assertSeeInOrder(['Total playtime', '120', 'Adventurer', '80 hrs to Veteran', 'Tier 4 of 10', 'Account age']);
});

test('public player profile shows the highest playtime tier as complete', function () {
    $player = MinecraftPlayer::factory()->create([
        'play_time' => 4000 * 3600,
    ]);

    $this->get(route(RoutesWebFront::FRONT_PROFILE_SHOW, $player->uuid))
        ->assertOk()
        ->assertSee('data-tier="celestial"', false)
        ->assertSee('Highest tier reached');
});

test('public player profile returns not found for an unknown UUID', function () {
    $this->get(route(RoutesWebFront::FRONT_PROFILE_SHOW, '00000000000000000000000000000000'))
        ->assertNotFound();
});

test('public player profile escapes the player-controlled nickname', function () {
    $player = MinecraftPlayer::factory()->create([
        'alias' => 'SafeAlias',
        'nickname' => '<script>alert(1)</script>',
    ]);

    $this->get(route(RoutesWebFront::FRONT_PROFILE_SHOW, $player->uuid))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});

test('public player profile shows game mode breakdown totalled across worlds', function () {
    $player = MinecraftPlayer::factory()->create();
    MinecraftPlayerWorldTime::factory()->for($player, 'player')->create([
        'survival_time' => 9 * 3600,
        'creative_time' => 2 * 3600,
        'adventure_time' => 0,
        'spectator_time' => 0,
    ]);
    MinecraftPlayerWorldTime::factory()->for($player, 'player')->create([
        'survival_time' => 3 * 3600,
        'creative_time' => 0,
        'adventure_time' => 4 * 3600,
        'spectator_time' => 0,
    ]);
    MinecraftPlayerWorldTime::factory()->create([
        'survival_time' => 100 * 3600,
    ]);

    $response = $this->get(route(RoutesWebFront::FRONT_PROFILE_SHOW, $player->uuid));

    $response->assertOk()
        ->assertSeeInOrder([
            'Game modes',
            'Survival', '66.7%', '12 hrs',
            'Creative', '11.1%', '2.0 hrs',
            'Adventure', '22.2%', '4.0 hrs',
            'Spectator', '0%', '0.0 hrs',
        ])
        ->assertSeeInOrder(['Favourite mode', 'Survival']);
});

test('public player profile shows an empty game mode state without recorded world time', function () {
    $player = MinecraftPlayer::factory()->create();

    $this->get(route(RoutesWebFront::FRONT_PROFILE_SHOW, $player->uuid))
        ->assertOk()
        ->assertSee('No game mode time recorded yet.')
        ->assertDontSee('data-game-mode-point=', false);
});

test('public player profile shows play time by weekday for the past year', function () {
    $this->travelTo('2026-05-10 12:00:00');

    $player = MinecraftPlayer::factory()->create();
    $otherPlayer = MinecraftPlayer::factory()->create();

    foreach ([
        [$player, '2026-05-04 10:00:00', 3600],
        [$player, '2026-05-06 10:00:00', 1800],
        [$player, '2026-04-29 10:00:00', 5400],
        [$player, '2025-04-29 10:00:00', 36_000],
        [$otherPlayer, '2026-05-05 10:00:00', 36_000],
    ] as [$sessionPlayer, $startsAt, $seconds]) {
        MinecraftPlayerSession::query()->create([
            'player_id' => $sessionPlayer->id,
            'seconds' => $seconds,
            'starts_at' => $startsAt,
            'ends_at' => Carbon::parse($startsAt)->addSeconds($seconds),
        ]);
    }

    $this->get(route(RoutesWebFront::FRONT_PROFILE_SHOW, $player->uuid))
        ->assertOk()
        ->assertSee('Most active on <span class="font-medium text-gray-200">Wednesdays</span>', false)
        ->assertSeeInOrder([
            'Monday', '1.0 hrs',
            'Tuesday', '0.0 hrs',
            'Wednesday', '2.0 hrs',
        ]);
});

test('public player profile shows derived average session and kills per death', function () {
    $player = MinecraftPlayer::factory()->create([
        'sessions' => 4,
        'play_time' => (5 * 3600) + 1800,
        'player_kills' => 3,
        'mob_kills' => 4,
        'deaths' => 2,
    ]);

    $this->get(route(RoutesWebFront::FRONT_PROFILE_SHOW, $player->uuid))
        ->assertOk()
        ->assertSeeInOrder(['Avg. session', '1h 22m'])
        ->assertSeeInOrder(['Kills per death', '3.50']);
});

test('public player profile shows time by named world with unnamed worlds combined last', function () {
    $player = MinecraftPlayer::factory()->create();
    $creative = MinecraftWorld::factory()->create(['name' => 'Creative World']);
    $survival = MinecraftWorld::factory()->create(['name' => 'Survival World']);
    $unvisited = MinecraftWorld::factory()->create(['name' => 'Unvisited World']);
    $noTime = [
        'survival_time' => 0,
        'creative_time' => 0,
        'adventure_time' => 0,
        'spectator_time' => 0,
    ];
    $unnamedWorldTimes = MinecraftPlayerWorldTime::factory()
        ->for($player, 'player')
        ->state(['world_id' => MinecraftWorld::factory()->unnamed()])
        ->count(2)
        ->create([...$noTime, 'survival_time' => 6 * 3600]);
    MinecraftPlayerWorldTime::factory()->for($player, 'player')->create([
        ...$noTime,
        'world_id' => $creative->id,
        'creative_time' => 2 * 3600,
    ]);
    MinecraftPlayerWorldTime::factory()->for($player, 'player')->create([
        'world_id' => $survival->id,
        'survival_time' => 3 * 3600,
        'creative_time' => 3600,
        'adventure_time' => 3600,
        'spectator_time' => 3600,
    ]);
    MinecraftPlayerWorldTime::factory()->for($player, 'player')->create([
        ...$noTime,
        'world_id' => $unvisited->id,
    ]);
    MinecraftPlayerWorldTime::factory()->create(['world_id' => $creative->id]);

    $this->get(route(RoutesWebFront::FRONT_PROFILE_SHOW, $player->uuid))
        ->assertOk()
        ->assertSeeInOrder([
            'Time by world',
            'Survival World', '6.0 hrs', '30%',
            'Creative World', '2.0 hrs', '10%',
            'Other worlds', '12 hrs', '60%',
        ])
        ->assertDontSee('Unvisited World')
        ->assertDontSee($unnamedWorldTimes->first()->world->uuid);
});

test('public player profile shows an empty world state without recorded world time', function () {
    $player = MinecraftPlayer::factory()->create();

    $this->get(route(RoutesWebFront::FRONT_PROFILE_SHOW, $player->uuid))
        ->assertOk()
        ->assertSee('No world time recorded yet.')
        ->assertDontSee('data-world-bar', false);
});
