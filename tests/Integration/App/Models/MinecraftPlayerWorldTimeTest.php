<?php

use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerWorldTime;
use Illuminate\Database\QueryException;

it('keeps one world-time aggregate per player and world', function () {
    $player = MinecraftPlayer::factory()->create();
    $worldUuid = '123e4567-e89b-12d3-a456-426614174000';
    MinecraftPlayerWorldTime::factory()->create([
        'player_id' => $player->id,
        'world_uuid' => $worldUuid,
    ]);

    expect(fn () => MinecraftPlayerWorldTime::factory()->create([
        'player_id' => $player->id,
        'world_uuid' => $worldUuid,
    ]))->toThrow(QueryException::class);
});
