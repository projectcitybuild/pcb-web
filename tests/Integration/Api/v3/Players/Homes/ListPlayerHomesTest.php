<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;

it('lists only the players homes alphabetically', function () {
    $player = MinecraftPlayer::factory()->create();
    $zoo = MinecraftHome::factory()->for($player, 'player')->create(['name' => 'zoo']);
    $base = MinecraftHome::factory()->for($player, 'player')->create(['name' => 'base']);
    MinecraftHome::factory()->for(MinecraftPlayer::factory(), 'player')->create(['name' => 'another']);

    $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$player->uuid}/homes")
        ->assertOk()
        ->assertJsonPath('total', 2)
        ->assertJsonPath('data.0.id', $base->id)
        ->assertJsonPath('data.0.name', 'base')
        ->assertJsonPath('data.1.id', $zoo->id);
});

it('returns 404 if player does not exist when listing homes', function () {
    $uuid = MinecraftUUID::random();

    $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$uuid->trimmed()}/homes")
        ->assertNotFound();
});
