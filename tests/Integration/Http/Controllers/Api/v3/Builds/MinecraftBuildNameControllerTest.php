<?php

use App\Models\MinecraftBuild;
use App\Models\MinecraftPlayer;

it('lists only the id and name of every build', function () {
    $owner = MinecraftPlayer::factory()->create();
    $castle = MinecraftBuild::factory()->for($owner, 'player')->create(['name' => 'castle']);
    $tower = MinecraftBuild::factory()->for($owner, 'player')->create(['name' => 'tower']);

    $this->withServerToken()
        ->getJson('http://api.localhost/v3/builds/names')
        ->assertOk()
        ->assertExactJson([
            ['id' => $castle->id, 'name' => 'castle'],
            ['id' => $tower->id, 'name' => 'tower'],
        ]);
});
