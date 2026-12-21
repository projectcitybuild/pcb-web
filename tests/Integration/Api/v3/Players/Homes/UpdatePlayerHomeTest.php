<?php

use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;

function updatedHomePayload(array $overrides = []): array
{
    return [
        'name' => 'new_name',
        'world' => 'new_world',
        'x' => 10,
        'y' => 11,
        'z' => 12,
        'pitch' => 13.0,
        'yaw' => 14.0,
        ...$overrides,
    ];
}

describe('validation', function () {
    it('rejects a name used by another of the players homes with 409', function () {
        $player = MinecraftPlayer::factory()->create();
        $home = MinecraftHome::factory()->for($player, 'player')->create(['name' => 'spawn']);
        MinecraftHome::factory()->for($player, 'player')->create(['name' => 'updated_spawn']);

        $this->withServerToken()
            ->putJson("http://api.localhost/v3/players/{$player->uuid}/homes/{$home->id}", updatedHomePayload(['name' => 'updated_spawn']))
            ->assertConflict()
            ->assertJsonPath('id', 'home_already_exists');

        expect($home->refresh()->name)->toBe('spawn');
    });

    it('allows a name used by another players home', function () {
        $player = MinecraftPlayer::factory()->create();
        $home = MinecraftHome::factory()->for($player, 'player')->create(['name' => 'spawn']);
        MinecraftHome::factory()->for(MinecraftPlayer::factory(), 'player')->create(['name' => 'updated_spawn']);

        $this->withServerToken()
            ->putJson("http://api.localhost/v3/players/{$player->uuid}/homes/{$home->id}", updatedHomePayload(['name' => 'updated_spawn']))
            ->assertOk();

        expect($home->refresh()->name)->toBe('updated_spawn');
    });

    it('allows keeping the same name', function () {
        $player = MinecraftPlayer::factory()->create();
        $home = MinecraftHome::factory()->for($player, 'player')->create(['name' => 'spawn']);

        $this->withServerToken()
            ->putJson("http://api.localhost/v3/players/{$player->uuid}/homes/{$home->id}", updatedHomePayload(['name' => 'spawn']))
            ->assertOk();

        expect($home->refresh()->world)->toBe('new_world');
    });

    it('requires a name and coordinates', function () {
        $player = MinecraftPlayer::factory()->create();
        $home = MinecraftHome::factory()->for($player, 'player')->create();

        $this->withServerToken()
            ->putJson("http://api.localhost/v3/players/{$player->uuid}/homes/{$home->id}", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name' => 'The name field is required.',
                'world' => 'The world field is required.',
            ]);
    });
});

it('updates a home', function () {
    $player = MinecraftPlayer::factory()->create();
    $home = MinecraftHome::factory()->for($player, 'player')->create(['name' => 'old_name']);

    $this->withServerToken()
        ->putJson("http://api.localhost/v3/players/{$player->uuid}/homes/{$home->id}", updatedHomePayload())
        ->assertOk()
        ->assertJsonFragment([
            'id' => $home->id,
            'name' => 'new_name',
            'player_id' => $player->id,
            'world' => 'new_world',
            'x' => 10,
            'y' => 11,
            'z' => 12,
            'pitch' => '13.0',
            'yaw' => '14.0',
        ]);

    $this->assertDatabaseHas(MinecraftHome::class, [
        'id' => $home->id,
        'player_id' => $player->id,
        'name' => 'new_name',
        'world' => 'new_world',
        'x' => 10,
        'y' => 11,
        'z' => 12,
        'pitch' => 13,
        'yaw' => 14,
    ]);
});

it('forbids updating another players home', function () {
    $player = MinecraftPlayer::factory()->create();
    $owner = MinecraftPlayer::factory()->create();
    $home = MinecraftHome::factory()->for($owner, 'player')->create(['name' => 'old_name']);

    $this->withServerToken()
        ->putJson("http://api.localhost/v3/players/{$player->uuid}/homes/{$home->id}", updatedHomePayload())
        ->assertForbidden();

    $this->assertDatabaseHas(MinecraftHome::class, [
        'id' => $home->id,
        'player_id' => $owner->id,
        'name' => 'old_name',
    ]);
});

it('rejects updates without a server token', function () {
    $player = MinecraftPlayer::factory()->create();
    $home = MinecraftHome::factory()->for($player, 'player')->create(['name' => 'old_name']);

    $this->putJson("http://api.localhost/v3/players/{$player->uuid}/homes/{$home->id}", updatedHomePayload())
        ->assertUnauthorized();

    expect($home->refresh()->name)->toBe('old_name');
});
