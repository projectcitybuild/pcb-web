<?php

use App\Http\Routes\RoutesWebAdmin;
use App\Models\CommandExecution;
use App\Models\MinecraftPlayer;
use App\Models\PlayerOpElevation;
use Illuminate\Support\Str;

it('scopes active elevations to those ending strictly after now', function () {
    $this->travelTo('2026-12-21 10:00:00');
    $active = PlayerOpElevation::factory()->create(['ended_at' => '2026-12-21 10:00:01']);
    PlayerOpElevation::factory()->create(['ended_at' => '2026-12-21 10:00:00']);
    PlayerOpElevation::factory()->create(['ended_at' => '2026-12-21 09:59:59']);

    $activeIds = PlayerOpElevation::query()->whereActive()->pluck('id')->all();

    expect($activeIds)->toBe([$active->id]);
});

it('links activity entries to the elevated player', function () {
    $player = MinecraftPlayer::factory()->create(['alias' => 'Notch']);
    $elevation = PlayerOpElevation::factory()->for($player, 'player')->create();

    expect($elevation->getActivitySubjectName())->toBe('OP elevation for Notch')
        ->and($elevation->getActivitySubjectLink())->toBe(route(RoutesWebAdmin::MANAGE_PLAYERS_SHOW, $player));
});

it('falls back to the elevation ID when the player no longer exists', function () {
    $elevation = PlayerOpElevation::factory()->create();
    $elevation->setRelation('player', null);

    expect($elevation->getActivitySubjectName())->toBe("OP elevation #{$elevation->id}")
        ->and($elevation->getActivitySubjectLink())->toBeNull();
});

it('relates command executions recorded during the elevation', function () {
    $elevation = PlayerOpElevation::factory()->create();
    $otherElevation = PlayerOpElevation::factory()->create();
    $executionId = Str::uuid()->toString();
    foreach ([[$executionId, $elevation->id], [Str::uuid()->toString(), $otherElevation->id]] as [$id, $elevationId]) {
        CommandExecution::create([
            'id' => $id,
            'elevation_id' => $elevationId,
            'actor_type' => 'player',
            'command_root' => 'gamemode',
            'was_op' => true,
            'outcome' => 'success',
            'created_at' => '2026-12-21 10:00:00',
        ]);
    }

    expect($elevation->commandExecutions()->pluck('id')->all())->toBe([$executionId])
        ->and(CommandExecution::findOrFail($executionId)->elevation->is($elevation))->toBeTrue();
});

it('creates past elevations that last three hours by default', function () {
    $elevation = PlayerOpElevation::factory()->create();

    expect($elevation->started_at->diffInHours($elevation->ended_at))->toEqual(3)
        ->and($elevation->ended_at->isPast())->toBeTrue();
});

it('creates ended elevations that started before they ended', function () {
    $elevation = PlayerOpElevation::factory()->ended()->create();

    expect($elevation->started_at->lessThan($elevation->ended_at))->toBeTrue()
        ->and($elevation->ended_at->isPast())->toBeTrue();
});
