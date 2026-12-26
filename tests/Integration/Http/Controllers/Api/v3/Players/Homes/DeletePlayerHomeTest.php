<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;

it('deletes a home owned by the player', function () {
    $player = MinecraftPlayer::factory()->create();
    $home = MinecraftHome::factory()->for($player, 'player')->create();
    $otherHome = MinecraftHome::factory()->for($player, 'player')->create();

    $this->withServerToken()
        ->deleteJson("http://api.localhost/v3/players/{$player->uuid}/homes/{$home->id}")
        ->assertOk()
        ->assertExactJson([]);

    $this->assertModelMissing($home);
    $this->assertModelExists($otherHome);
});

it('forbids deleting another players home', function () {
    $player = MinecraftPlayer::factory()->create();
    $home = MinecraftHome::factory()->for(MinecraftPlayer::factory(), 'player')->create();

    $this->withServerToken()
        ->deleteJson("http://api.localhost/v3/players/{$player->uuid}/homes/{$home->id}")
        ->assertForbidden();

    $this->assertModelExists($home);
});

it('rejects deletion without a server token', function () {
    $player = MinecraftPlayer::factory()->create();
    $home = MinecraftHome::factory()->for($player, 'player')->create();

    $this->deleteJson("http://api.localhost/v3/players/{$player->uuid}/homes/{$home->id}")
        ->assertUnauthorized();

    $this->assertModelExists($home);
});

it('returns 404 when the player does not exist', function () {
    $home = MinecraftHome::factory()->for(MinecraftPlayer::factory(), 'player')->create();
    $uuid = MinecraftUUID::random()->trimmed();

    $this->withServerToken()
        ->deleteJson("http://api.localhost/v3/players/{$uuid}/homes/{$home->id}")
        ->assertNotFound();

    $this->assertModelExists($home);
});
