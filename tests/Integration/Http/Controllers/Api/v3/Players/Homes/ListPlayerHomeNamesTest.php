<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;

it('lists only the id and name of the players homes', function () {
    $player = MinecraftPlayer::factory()->create();
    $home = MinecraftHome::factory()->for($player, 'player')->create(['name' => 'base']);
    MinecraftHome::factory()->for(MinecraftPlayer::factory(), 'player')->create(['name' => 'another']);

    $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$player->uuid}/homes/names")
        ->assertOk()
        ->assertExactJson([
            ['id' => $home->id, 'name' => 'base'],
        ]);
});

it('returns 404 when the player does not exist', function () {
    $uuid = MinecraftUUID::random()->trimmed();

    $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$uuid}/homes/names")
        ->assertNotFound()
        ->assertJsonPath('message', 'Player not found');
});
