<?php

use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerWorldTime;
use App\Models\MinecraftWorld;
use Illuminate\Database\QueryException;

it('keeps one world-time aggregate per player and world', function () {
    $player = MinecraftPlayer::factory()->create();
    $world = MinecraftWorld::factory()->create();
    MinecraftPlayerWorldTime::factory()->create([
        'player_id' => $player->id,
        'world_id' => $world->id,
    ]);

    expect(fn () => MinecraftPlayerWorldTime::factory()->create([
        'player_id' => $player->id,
        'world_id' => $world->id,
    ]))->toThrow(QueryException::class);
});
