<?php

use App\Domains\Permissions\WebAnalyzePermission;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\CommandExecution;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerTeleport;
use App\Models\MinecraftWarp;
use App\Models\MinecraftWorld;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    $this->travelTo('2026-07-15 12:00:00');

    $this->runWarp = fn (MinecraftPlayer $player, string $input, array $attributes = []) => CommandExecution::create([
        'id' => (string) Str::uuid(),
        'actor_type' => 'player',
        'command_root' => 'warp',
        'command_input' => $input,
        'was_op' => false,
        'outcome' => 'unknown',
        'player_id' => $player->id,
        'created_at' => '2026-07-14 10:00:00',
        ...$attributes,
    ]);
    $this->visitPage = fn () => $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_WORLDS_AND_WARPS, ['from' => '2026-07-14', 'to' => '2026-07-14']))
        ->assertOk();
});

it('is only for staff with the analyze permission', function (string $permission, int $status) {
    $staff = $this->createStaffAccountWithPermissions([$permission]);

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::ANALYZE_WORLDS_AND_WARPS))
        ->assertStatus($status);
})->with([
    'analyze permission' => [WebAnalyzePermission::VIEW->value, 200],
    'another permission' => [WebManagePermission::WORLDS_VIEW->value, 403],
]);

it('ranks worlds by their visitors, and routes by their teleports', function () {
    $hub = MinecraftWorld::factory()->create(['name' => 'Hub', 'uuid' => '11111111-1111-4111-8111-111111111111']);
    $creative = MinecraftWorld::factory()->create(['name' => 'Creative', 'uuid' => '22222222-2222-4222-8222-222222222222']);
    $unnamed = MinecraftWorld::factory()->unnamed()->create(['uuid' => '33333333-3333-4333-8333-333333333333']);
    [$frequent, $other] = MinecraftPlayer::factory()->count(2)->create();
    $teleport = fn (MinecraftPlayer $player, MinecraftWorld $from, MinecraftWorld $to, string $at = '2026-07-14 10:00:00') => MinecraftPlayerTeleport::factory()->create([
        'player_id' => $player->id,
        'from_world_id' => $from->id,
        'to_world_id' => $to->id,
        'teleported_at' => $at,
    ]);

    // One player going somewhere often does not make it more visited.
    $teleport($frequent, $hub, $unnamed);
    $teleport($frequent, $hub, $unnamed);
    $teleport($frequent, $hub, $unnamed);
    $teleport($frequent, $hub, $creative);
    $teleport($other, $hub, $creative, '2026-07-14 23:59:59');
    // Within a world, and outside the range
    $teleport($other, $hub, $hub);
    $teleport($other, $creative, $hub, '2026-07-13 23:59:59');
    $teleport($other, $creative, $hub, '2026-07-15 00:00:00');

    $hubData = ['uuid' => $hub->uuid, 'name' => 'Hub'];
    $creativeData = ['uuid' => $creative->uuid, 'name' => 'Creative'];
    $unnamedData = ['uuid' => $unnamed->uuid, 'name' => null];

    ($this->visitPage)()->assertInertia(fn (Assert $page) => $page
        ->component('WorldsAndWarps/WorldsAndWarpsDashboard')
        ->where('worlds', [
            'totalPlayers' => 2,
            'worlds' => [[...$creativeData, 'players' => 2], [...$unnamedData, 'players' => 1]],
        ])
        ->where('routes', [
            ['from' => $hubData, 'to' => $unnamedData, 'teleports' => 3, 'players' => 1],
            ['from' => $hubData, 'to' => $creativeData, 'teleports' => 2, 'players' => 2],
        ])
    );
});

it('counts the uses of each warp, however its name was typed', function () {
    MinecraftWarp::factory()->create(['name' => 'Spawn City']);
    MinecraftWarp::factory()->create(['name' => 'museum']);
    MinecraftWarp::factory()->create(['name' => 'arena']);
    [$first, $second] = MinecraftPlayer::factory()->count(2)->create();

    ($this->runWarp)($first, 'warp "Spawn City"');
    ($this->runWarp)($first, 'pcbridge:warp "spawn city"');
    ($this->runWarp)($second, 'WARP  "Spawn City" ');
    ($this->runWarp)($second, 'warp museum');

    ($this->visitPage)()->assertInertia(fn (Assert $page) => $page
        ->where('warps', [
            'popular' => [
                ['name' => 'Spawn City', 'uses' => 3, 'players' => 2],
                ['name' => 'museum', 'uses' => 1, 'players' => 1],
            ],
            'unused' => ['arena'],
            'unknownUses' => 0,
        ])
    );
});

it('counts names without a warp apart, and ignores other commands', function () {
    MinecraftWarp::factory()->create(['name' => 'museum']);
    $player = MinecraftPlayer::factory()->create();

    ($this->runWarp)($player, 'warp musuem');
    ($this->runWarp)($player, 'warp');
    ($this->runWarp)($player, 'warps museum', ['command_root' => 'warps']);
    ($this->runWarp)($player, 'warp museum', ['actor_type' => 'console', 'player_id' => null]);
    ($this->runWarp)($player, 'warp museum', ['created_at' => '2026-07-15 00:00:00']);

    ($this->visitPage)()->assertInertia(fn (Assert $page) => $page
        ->where('warps', ['popular' => [], 'unused' => ['museum'], 'unknownUses' => 1])
    );
});
