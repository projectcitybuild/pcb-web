<?php

use App\Domains\MinecraftCommands\Services\CommandExecutionAnalyticsService;
use App\Models\CommandExecution;
use App\Models\MinecraftPlayer;
use App\Models\PlayerOpElevation;
use Illuminate\Support\Str;

function recordCommandExecution(
    string $commandRoot,
    ?int $playerId = null,
    bool $wasOp = false,
    ?int $elevationId = null,
    string $createdAt = '2026-07-14 12:00:00',
): void {
    CommandExecution::create([
        'id' => Str::uuid()->toString(),
        'player_id' => $playerId,
        'elevation_id' => $elevationId,
        'actor_type' => 'player',
        'command_root' => $commandRoot,
        'command_input' => null,
        'was_op' => $wasOp,
        'outcome' => 'success',
        'created_at' => $createdAt,
    ]);
}

it('counts executions per command in alphabetical order', function () {
    recordCommandExecution('say');
    recordCommandExecution('give');
    recordCommandExecution('give');

    $totals = app(CommandExecutionAnalyticsService::class)->totalExecutionsByCommand();

    expect($totals->map(fn (object $row): array => (array) $row)->all())->toBe([
        ['command_root' => 'give', 'execution_count' => 2],
        ['command_root' => 'say', 'execution_count' => 1],
    ]);
});

it('counts distinct players per command, ignoring executions without a player', function () {
    $player = MinecraftPlayer::factory()->create();
    $otherPlayer = MinecraftPlayer::factory()->create();
    recordCommandExecution('give', $player->id);
    recordCommandExecution('give', $player->id);
    recordCommandExecution('give', $otherPlayer->id);
    recordCommandExecution('say');

    $distinctPlayers = app(CommandExecutionAnalyticsService::class)->distinctPlayersByCommand();

    expect($distinctPlayers->map(fn (object $row): array => (array) $row)->all())->toBe([
        ['command_root' => 'give', 'distinct_player_count' => 2],
        ['command_root' => 'say', 'distinct_player_count' => 0],
    ]);
});

it('counts executions per day and command within an inclusive range', function () {
    recordCommandExecution('give', createdAt: '2026-07-13 23:59:59');
    recordCommandExecution('give', createdAt: '2026-07-14 00:00:00');
    recordCommandExecution('give', createdAt: '2026-07-14 18:00:00');
    recordCommandExecution('say', createdAt: '2026-07-14 09:00:00');
    recordCommandExecution('say', createdAt: '2026-07-15 23:59:59');
    recordCommandExecution('say', createdAt: '2026-07-16 00:00:00');

    $overTime = app(CommandExecutionAnalyticsService::class)->totalExecutionsByCommandOverTime(
        now()->setDateTime(2026, 7, 14, 0, 0, 0),
        now()->setDateTime(2026, 7, 15, 23, 59, 59),
    );

    expect($overTime->map(fn (object $row): array => (array) $row)->all())->toBe([
        ['execution_date' => '2026-07-14', 'command_root' => 'give', 'execution_count' => 2],
        ['execution_date' => '2026-07-14', 'command_root' => 'say', 'execution_count' => 1],
        ['execution_date' => '2026-07-15', 'command_root' => 'say', 'execution_count' => 1],
    ]);
});

it('ranks the most frequently used commands with ties broken alphabetically', function () {
    recordCommandExecution('tp');
    recordCommandExecution('tp');
    recordCommandExecution('say');
    recordCommandExecution('give');
    recordCommandExecution('warp');

    $mostFrequent = app(CommandExecutionAnalyticsService::class)->mostFrequentlyUsedCommands(limit: 3);

    expect($mostFrequent->pluck('command_root')->all())->toBe(['tp', 'give', 'say']);
});

it('counts executions while op, during elevations and outside elevations', function () {
    $player = MinecraftPlayer::factory()->create();
    $elevation = PlayerOpElevation::factory()->for($player, 'player')->create();
    recordCommandExecution('give', $player->id, wasOp: true, elevationId: $elevation->id);
    recordCommandExecution('give', $player->id, wasOp: true, elevationId: $elevation->id);
    recordCommandExecution('say', wasOp: true);
    recordCommandExecution('op', $player->id);
    recordCommandExecution('warp', $player->id);

    $analytics = app(CommandExecutionAnalyticsService::class);

    expect($analytics->commandsExecutedWhileOp())->toBe(3)
        ->and($analytics->commandsExecutedDuringElevations())->toBe(2)
        ->and($analytics->commandsExecutedOutsideElevations())->toBe(3);
});
