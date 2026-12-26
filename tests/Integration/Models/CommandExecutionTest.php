<?php

use App\Models\CommandExecution;
use App\Models\PlayerOpElevation;

it('prunes commands from days more than a year ago and keeps their elevation', function () {
    $this->travelTo('2027-12-24 02:00:00');
    $elevation = PlayerOpElevation::factory()->create();
    $attributes = [
        'elevation_id' => $elevation->id,
        'actor_type' => 'player',
        'command_root' => 'gamemode',
        'was_op' => true,
    ];
    $expired = CommandExecution::create([...$attributes, 'created_at' => '2026-12-23 23:59:59']);
    $kept = CommandExecution::create([...$attributes, 'created_at' => '2026-12-24 00:00:00']);

    $this->artisan('model:prune', ['--model' => [CommandExecution::class]])->assertSuccessful();

    $this->assertModelMissing($expired);
    $this->assertModelExists($kept);
    $this->assertModelExists($elevation);
});
