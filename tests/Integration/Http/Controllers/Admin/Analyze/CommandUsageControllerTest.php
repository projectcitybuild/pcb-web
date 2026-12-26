<?php

use App\Domains\Permissions\WebAnalyzePermission;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\CommandExecution;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    $this->travelTo('2026-07-15 12:00:00');
});

function recordCommandUsage(string $command, array $attributes = []): void
{
    CommandExecution::create([
        'id' => Str::uuid()->toString(),
        'actor_type' => 'player',
        'command_root' => $command,
        'command_input' => $command,
        'was_op' => false,
        'outcome' => 'success',
        'created_at' => '2026-07-15 09:00:00',
        ...$attributes,
    ]);
}

it('redirects the area root to command usage', function () {
    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_INDEX))
        ->assertRedirect(route(RoutesWebAdmin::ANALYZE_COMMAND_USAGE));
});

it('forbids staff without the analyze permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::WORLDS_VIEW->value]);

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::ANALYZE_COMMAND_USAGE))
        ->assertForbidden();
});

it('allows staff with the analyze permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebAnalyzePermission::VIEW->value]);

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::ANALYZE_COMMAND_USAGE))
        ->assertOk();
});

it('summarizes the last 30 days and compares them with the 30 days before', function () {
    recordCommandUsage('warp');
    recordCommandUsage('warp', ['created_at' => '2026-06-16 00:00:00']);
    recordCommandUsage('give');
    recordCommandUsage('stop', ['actor_type' => 'console']);
    // Directly before the range, then before the period it is compared with.
    recordCommandUsage('warp', ['created_at' => '2026-06-15 11:59:59']);
    recordCommandUsage('warp', ['created_at' => '2026-05-16 23:59:59']);

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_COMMAND_USAGE))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('CommandUsage/CommandUsageDashboard')
            ->where('filters.from', '2026-06-16')
            ->where('filters.to', '2026-07-15')
            ->where('dashboard.summary.current', ['executions' => 4, 'commands' => 3])
            ->where('dashboard.summary.previous', ['executions' => 1, 'commands' => 1])
            ->where('dashboard.actorTypes', [
                ['actorType' => 'player', 'executions' => 3],
                ['actorType' => 'console', 'executions' => 1],
            ])
            ->where('commandOptions', ['give', 'stop', 'warp'])
        );
});

it('compares only with a period whose commands are all still kept', function (string $from, ?array $previous) {
    recordCommandUsage('warp', ['created_at' => '2025-07-15 00:00:00']);

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_COMMAND_USAGE, ['from' => $from, 'to' => '2026-07-15']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.summary.previous', $previous)
        );
})->with([
    'starts on the first day that is kept' => ['2026-01-14', ['executions' => 1, 'commands' => 1]],
    'starts a day too early' => ['2026-01-13', null],
]);

it('compares an unfinished day with the same part of the day before', function () {
    recordCommandUsage('warp', ['created_at' => '2026-07-14 11:00:00']);
    recordCommandUsage('warp', ['created_at' => '2026-07-14 18:00:00']);

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_COMMAND_USAGE, ['from' => '2026-07-15', 'to' => '2026-07-15']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.summary.current.executions', 0)
            ->where('dashboard.summary.previous.executions', 1)
        );
});

it('groups the timeline into longer intervals for longer ranges', function (string $from, string $to, string $interval, int $count, int $index, string $start) {
    recordCommandUsage('warp', ['created_at' => '2026-07-10 05:30:00']);
    recordCommandUsage('warp', ['created_at' => '2026-07-10 05:45:00']);

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_COMMAND_USAGE, ['from' => $from, 'to' => $to]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.interval', $interval)
            ->has('dashboard.timeline', $count)
            ->where("dashboard.timeline.$index", ['start' => $start, 'executions' => 2])
        );
})->with([
    'two days by hour' => ['2026-07-09', '2026-07-10', 'hour', 48, 29, '2026-07-10T05:00:00+00:00'],
    'three days by day' => ['2026-07-08', '2026-07-10', 'day', 3, 2, '2026-07-10'],
    'more than 92 days by week' => ['2026-04-01', '2026-07-10', 'week', 15, 14, '2026-07-08'],
]);

it('narrows the charts and the table with each filter', function (array $query) {
    $alice = MinecraftPlayer::factory()->create(['alias' => 'Alice']);
    $bob = MinecraftPlayer::factory()->create(['alias' => 'Bob']);
    recordCommandUsage('gamemode', [
        'player_id' => $alice->id,
        'actor_type' => 'rcon',
        'command_input' => 'gamemode creative',
        'was_op' => true,
        'outcome' => null,
    ]);
    recordCommandUsage('warp', ['player_id' => $bob->id]);

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_COMMAND_USAGE, $query))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.summary.current.executions', 1)
            ->has('commands.data', 1)
            ->where('commands.data.0.command', 'gamemode')
        );
})->with([
    'command' => [['command' => 'gamemode']],
    'command typed with a slash' => [['command' => '/gamemode']],
    'command text' => [['input' => 'creative']],
    'player' => [['player' => 'lic']],
    'actor' => [['actor_type' => 'rcon']],
    'missing outcome' => [['outcome' => 'not_recorded']],
    'OP' => [['op' => 'yes']],
]);

it('matches only the exact command and combines filters', function () {
    recordCommandUsage('tp');
    recordCommandUsage('tp', ['was_op' => true]);
    recordCommandUsage('tphere');

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_COMMAND_USAGE, ['command' => 'tp', 'op' => 'no']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.summary.current.executions', 1)
            ->where('filters.command', 'tp')
            ->where('filters.op', 'no')
        );
});

it('lists the most used commands first unless another order is requested', function (array $query, array $commands) {
    recordCommandUsage('warp');
    recordCommandUsage('warp');
    recordCommandUsage('back');

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_COMMAND_USAGE, $query))
        ->assertInertia(fn (Assert $page) => $page
            ->where('commands.data', fn ($rows): bool => collect($rows)->pluck('command')->all() === $commands)
        );
})->with([
    'default' => [[], ['warp', 'back']],
    'by command' => [['sort' => 'command', 'direction' => 'asc'], ['back', 'warp']],
]);

it('totals each command in the table', function () {
    $player = MinecraftPlayer::factory()->create();
    recordCommandUsage('warp', ['player_id' => $player->id, 'outcome' => 'failure']);
    recordCommandUsage('warp', ['player_id' => $player->id, 'was_op' => true, 'created_at' => '2026-07-15 10:00:00']);

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_COMMAND_USAGE))
        ->assertInertia(fn (Assert $page) => $page
            ->where('commands.data.0', [
                'command' => 'warp',
                'executions' => 2,
                'players' => 1,
                'opExecutions' => 1,
                'failures' => 1,
                'lastUsedAt' => '2026-07-15T10:00:00+00:00',
            ])
        );
});

it('pages the table by command and keeps the filters', function () {
    foreach (range(1, 26) as $number) {
        recordCommandUsage(sprintf('command%02d', $number));
    }
    recordCommandUsage('command01');

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_COMMAND_USAGE, ['op' => 'no', 'page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('commands.total', 26)
            ->has('commands.data', 1)
            ->where('commands.data.0.command', 'command26')
            ->where('commands.links.1.url', fn (string $url): bool => str_contains($url, 'op=no'))
        );
});

it('rejects invalid filters', function (array $query, string $field) {
    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_COMMAND_USAGE, $query))
        ->assertSessionHasErrors($field);
})->with([
    'end before start' => [['from' => '2026-07-10', 'to' => '2026-07-09'], 'to'],
    'range over 366 days' => [['from' => '2025-07-14', 'to' => '2026-07-15'], 'from'],
    'unknown actor' => [['actor_type' => 'ghost'], 'actor_type'],
    'unknown outcome' => [['outcome' => 'maybe'], 'outcome'],
    'unknown OP status' => [['op' => 'sometimes'], 'op'],
]);
