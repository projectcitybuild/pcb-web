<?php

use App\Domains\Permissions\WebAnalyzePermission;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;
use App\Models\MinecraftPlayerWorldTime;
use App\Models\MinecraftWorld;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    $this->travelTo('2026-07-15 12:00:00');
});

function recordPlayerSession(string $startsAt, ?string $endsAt, ?string $lastSeenAt = null): void
{
    MinecraftPlayerSession::create([
        'player_id' => MinecraftPlayer::factory()->create()->id,
        'starts_at' => $startsAt,
        'ends_at' => $endsAt,
        'last_seen_at' => $lastSeenAt ?? $endsAt,
    ]);
}

it('forbids staff without the analyze permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::WORLDS_VIEW->value]);

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::ANALYZE_SERVER))
        ->assertForbidden();
});

it('allows staff with the analyze permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebAnalyzePermission::VIEW->value]);

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::ANALYZE_SERVER))
        ->assertOk();
});

it('shows the most players online at once in each hour', function () {
    recordPlayerSession('2026-07-14 01:10:00', '2026-07-14 01:30:00');
    // Starts when the first session ends, so the two are never online together.
    recordPlayerSession('2026-07-14 01:30:00', '2026-07-14 04:15:00');
    recordPlayerSession('2026-07-14 01:40:00', '2026-07-14 02:00:00');
    recordPlayerSession('2026-07-14 04:05:00', '2026-07-14 04:10:00');

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_SERVER, ['from' => '2026-07-14', 'to' => '2026-07-14']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Server/ServerDashboard')
            ->where('interval', 'hour')
            ->where('peak', 2)
            ->has('timeline', 24)
            ->where('timeline.1.start', '2026-07-14T01:00:00+00:00')
            ->where('timeline', fn ($timeline): bool => collect($timeline)->pluck('players')->take(6)->all() === [0, 2, 1, 1, 2, 0])
        );
});

it('counts only the part of a session within the range', function () {
    recordPlayerSession('2026-07-13 12:00:00', '2026-07-14 12:00:00');
    recordPlayerSession('2026-07-14 18:00:00', '2026-07-15 06:00:00');
    recordPlayerSession('2026-07-13 01:00:00', '2026-07-14 00:00:00');
    recordPlayerSession('2026-07-15 00:00:00', '2026-07-15 01:00:00');

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_SERVER, ['from' => '2026-07-14', 'to' => '2026-07-14']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('peak', 1)
            ->where('average', 0.8)
            ->where('timeline.0.players', 1)
            ->where('timeline.11.players', 1)
            ->where('timeline.12.players', 0)
            ->where('timeline.18.players', 1)
            ->where('timeline.23.players', 1)
        );
});

it('counts an open session until the player was last seen', function () {
    recordPlayerSession('2026-07-15 08:30:00', null, '2026-07-15 09:30:00');

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_SERVER, ['from' => '2026-07-15', 'to' => '2026-07-15']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('timeline', 13)
            ->where('timeline', fn ($timeline): bool => collect($timeline)->pluck('players')->all() === [0, 0, 0, 0, 0, 0, 0, 0, 1, 1, 0, 0, 0])
        );
});

it('averages the players online over each hour of the week', function () {
    // The range has two Mondays, so every value of a Monday is an average of two hours.
    recordPlayerSession('2026-07-05 23:00:00', '2026-07-06 00:30:00');
    recordPlayerSession('2026-07-13 00:00:00', '2026-07-13 01:00:00');
    recordPlayerSession('2026-07-13 00:00:00', '2026-07-13 01:00:00');
    // A Sunday evening into the last Monday
    recordPlayerSession('2026-07-12 23:30:00', '2026-07-13 00:30:00');

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_SERVER, ['from' => '2026-07-06', 'to' => '2026-07-13']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('busyHours', 7)
            ->has('busyHours.0', 24)
            ->where('busyHours.0.0', 1.5)
            ->where('busyHours.0.1', 0)
            ->where('busyHours.6.23', 0.5)
        );
});

it('does not report busy hours that are not in the range or have not happened yet', function () {
    // Today is Wednesday, and it is noon.
    recordPlayerSession('2026-07-15 11:00:00', '2026-07-15 12:00:00');

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_SERVER, ['from' => '2026-07-15', 'to' => '2026-07-15']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('busyHours.2.11', 1)
            ->where('busyHours.2.13', null)
            ->where('busyHours.1.11', null)
        );
});

it('uses longer intervals for longer ranges', function (array $query, string $interval, int $count) {
    recordPlayerSession('2026-07-14 01:00:00', '2026-07-14 02:00:00');

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_SERVER, $query))
        ->assertInertia(fn (Assert $page) => $page
            ->where('interval', $interval)
            ->has('timeline', $count)
            ->where('peak', 1)
        );
})->with([
    'last 30 days by default' => [[], 'day', 30],
    'more than 92 days' => [['from' => '2026-04-08', 'to' => '2026-07-14'], 'week', 14],
]);

it('totals the playtime of all players per world, longest first', function () {
    $creative = MinecraftWorld::factory()->create(['name' => 'Creative', 'uuid' => '11111111-1111-4111-8111-111111111111']);
    $unnamed = MinecraftWorld::factory()->unnamed()->create(['uuid' => '22222222-2222-4222-8222-222222222222']);
    MinecraftPlayerWorldTime::factory()->count(2)->create([
        'world_id' => $creative->id,
        'survival_time' => 10,
        'creative_time' => 100,
        'adventure_time' => 1,
        'spectator_time' => 2,
    ]);
    MinecraftPlayerWorldTime::factory()->create([
        'world_id' => $unnamed->id,
        'survival_time' => 300,
        'creative_time' => 0,
        'adventure_time' => 0,
        'spectator_time' => 0,
    ]);

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_SERVER))
        ->assertInertia(fn (Assert $page) => $page
            ->where('worldPlayTime', [
                'totalSeconds' => 526,
                'otherSeconds' => 0,
                'worlds' => [
                    ['uuid' => '22222222-2222-4222-8222-222222222222', 'name' => null, 'seconds' => 300],
                    ['uuid' => '11111111-1111-4111-8111-111111111111', 'name' => 'Creative', 'seconds' => 226],
                ],
            ])
            ->where('gameModePlayTime', ['survivalSeconds' => 320, 'creativeSeconds' => 200])
        );
});

it('combines the worlds after the first ten', function () {
    foreach (range(1, 12) as $seconds) {
        MinecraftPlayerWorldTime::factory()->create([
            'survival_time' => $seconds,
            'creative_time' => 0,
            'adventure_time' => 0,
            'spectator_time' => 0,
        ]);
    }

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_SERVER))
        ->assertInertia(fn (Assert $page) => $page
            ->has('worldPlayTime.worlds', 10)
            ->where('worldPlayTime.otherSeconds', 3)
            ->where('worldPlayTime.totalSeconds', 78)
        );
});

it('rejects a range over 366 days', function () {
    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_SERVER, ['from' => '2025-07-14', 'to' => '2026-07-15']))
        ->assertSessionHasErrors('from');
});
