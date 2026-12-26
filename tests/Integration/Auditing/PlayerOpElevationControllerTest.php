<?php

use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\CommandExecution;
use App\Models\MinecraftPlayer;
use App\Models\PlayerOpElevation;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
});

it('renders grantor details and a paginated command history', function () {
    $this->travelTo('2026-12-21 10:00:00');
    $admin = $this->adminAccount();
    $this->actingAs($admin);

    $player = MinecraftPlayer::factory()->create(['alias' => 'Audit Player']);
    $elevation = PlayerOpElevation::factory()
        ->for($player, 'player')
        ->create([
            'started_at' => now()->subHour(),
            'ended_at' => now(),
        ]);

    $elevation->audits()->create([
        'event' => 'created',
        'user_type' => $admin->getMorphClass(),
        'user_id' => $admin->getKey(),
        'old_values' => [],
        'new_values' => [],
    ]);

    $commands = [];

    for ($index = 0; $index < 55; $index++) {
        $commands[] = [
            'id' => Str::uuid()->toString(),
            'player_id' => $player->id,
            'elevation_id' => $elevation->id,
            'actor_type' => 'player',
            'command_root' => 'say',
            'command_input' => "say {$index}",
            'was_op' => true,
            'outcome' => 'success',
            'created_at' => now()->subSeconds($index)->toDateTimeString(),
        ];
    }

    $commands[] = [
        'id' => Str::uuid()->toString(),
        'player_id' => $player->id,
        'elevation_id' => PlayerOpElevation::factory()->create()->id,
        'actor_type' => 'player',
        'command_root' => 'say',
        'command_input' => 'say from another elevation',
        'was_op' => true,
        'outcome' => 'success',
        'created_at' => now()->addMinute()->toDateTimeString(),
    ];

    CommandExecution::query()->insert($commands);

    $this->get(route(RoutesWebAdmin::AUDITING_OP_ELEVATIONS_SHOW, $elevation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('OpElevations/OpElevationShow')
            ->where('elevation.player.alias', 'Audit Player')
            ->where('elevation.grantor', $admin->username)
            ->where('elevation.startedAt', '2026-12-21T09:00:00+00:00')
            ->where('elevation.endedAt', '2026-12-21T10:00:00+00:00')
            ->where('hasExpiredCommands', false)
            ->where('commands.total', 55)
            ->has('commands.data', 50)
            ->where('commands.data.0.commandInput', 'say 0')
            ->where('commands.data.0.actorType', 'player')
            ->where('commands.data.0.wasOp', true)
            ->where('commands.data.0.outcome', 'success')
        );
});

it('tells apart an elevation without commands from one whose commands were deleted', function (string $startedAt, bool $hasExpiredCommands) {
    $this->travelTo('2026-12-21 10:00:00');
    $elevation = PlayerOpElevation::factory()->create(['started_at' => $startedAt]);

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::AUDITING_OP_ELEVATIONS_SHOW, $elevation))
        ->assertInertia(fn (Assert $page) => $page
            ->where('commands.total', 0)
            ->where('hasExpiredCommands', $hasExpiredCommands)
        );
})->with([
    'started on the first day that is kept' => ['2025-12-21 00:00:00', false],
    'started just before' => ['2025-12-20 23:59:59', true],
]);

it('forbids non-administrators from viewing elevation command histories', function () {
    $elevation = PlayerOpElevation::factory()->create();

    $this->actingAs(Account::factory()->create())
        ->get(route(RoutesWebAdmin::AUDITING_OP_ELEVATIONS_SHOW, $elevation))
        ->assertForbidden();
});

it('sorts the elevation list by a requested column', function () {
    $this->actingAs($this->adminAccount());
    PlayerOpElevation::factory()->create(['reason' => 'Zoning cleanup']);
    PlayerOpElevation::factory()->create(['reason' => 'Annual maintenance']);

    $this->get(route(RoutesWebAdmin::AUDITING_OP_ELEVATIONS_INDEX, ['sort' => 'reason', 'direction' => 'asc']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('OpElevations/OpElevationList')
            ->where('sort', 'reason')
            ->where('direction', 'asc')
            ->where('elevations.data.0.reason', 'Annual maintenance')
            ->where('elevations.data.1.reason', 'Zoning cleanup')
        );
});
