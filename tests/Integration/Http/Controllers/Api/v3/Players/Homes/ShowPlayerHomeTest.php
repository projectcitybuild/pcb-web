<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftWorld;

it('shows a home owned by the player', function () {
    $player = MinecraftPlayer::factory()->create();
    $world = MinecraftWorld::factory()->create(['name' => 'survival']);
    $home = MinecraftHome::factory()->for($player, 'player')->for($world, 'world')->create([
        'name' => 'base',
        'x' => 10,
        'y' => 64,
        'z' => -5,
    ]);

    $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$player->uuid}/homes/{$home->id}")
        ->assertOk()
        ->assertJsonPath('id', $home->id)
        ->assertJsonPath('player_id', $player->id)
        ->assertJsonPath('name', 'base')
        ->assertJsonPath('world_uuid', $world->uuid)
        ->assertJsonPath('world_name', 'survival')
        ->assertJsonPath('x', 10)
        ->assertJsonPath('y', 64)
        ->assertJsonPath('z', -5);
});

it('returns 403 when accessing another players home', function () {
    $player = MinecraftPlayer::factory()->create();
    $home = MinecraftHome::factory()->for(MinecraftPlayer::factory(), 'player')->create();

    $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$player->uuid}/homes/{$home->id}")
        ->assertForbidden();
});

it('returns 404 when the player does not exist', function () {
    $home = MinecraftHome::factory()->for(MinecraftPlayer::factory(), 'player')->create();
    $uuid = MinecraftUUID::random()->trimmed();

    $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$uuid}/homes/{$home->id}")
        ->assertNotFound();
});

it('returns 404 when the home does not exist', function () {
    $player = MinecraftPlayer::factory()->create();

    $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$player->uuid}/homes/999999")
        ->assertNotFound();
});
