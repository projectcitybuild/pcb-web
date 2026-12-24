<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftWorld;
use Illuminate\Testing\Fluent\AssertableJson;

it('rejects updates without a server token', function () {
    $player = MinecraftPlayer::factory()->create(['alias' => 'original']);

    $this->patchJson("http://api.localhost/v3/players/$player->uuid", [
        'alias' => 'foobar',
    ])->assertUnauthorized();

    expect($player->refresh()->alias)->toBe('original');
});

it('rejects an invalid Minecraft UUID', function () {
    $this->withServerToken()
        ->patchJson('http://api.localhost/v3/players/invalid')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['uuid' => 'Invalid Minecraft UUID format']);
});

it('returns 404 if player does not exist', function () {
    $uuid = MinecraftUUID::random();

    $this->withServerToken()
        ->patchJson("http://api.localhost/v3/players/$uuid")
        ->assertNotFound();
});

it('updates present fields', function () {
    $this->freezeTime(function ($now) {
        $now->setMicroseconds(0);
        $player = MinecraftPlayer::factory()->create();

        $this->withServerToken()
            ->patchJson("http://api.localhost/v3/players/$player->uuid", [
                'alias' => 'new_alias',
                'nickname' => 'new_nickname',
                'muted' => true,
                'walk_speed' => 10.5,
                'fly_speed' => 11.5,
                'teleport_mode' => 'auto',
                'move_mode' => 'fly',
                'last_location_world_uuid' => '123e4567-e89b-12d3-a456-426614174000',
                'last_location_x' => 12.5,
                'last_location_y' => 64.0,
                'last_location_z' => -8.25,
                'last_location_pitch' => 30.0,
                'last_location_yaw' => 180.0,
            ])
            ->assertOk()
            ->assertJson(fn (AssertableJson $json) => $json
                ->where('alias', 'new_alias')
                ->where('nickname', 'new_nickname')
                ->where('muted', (int) true)
                ->where('walk_speed', 10.5)
                ->where('fly_speed', 11.5)
                ->where('teleport_mode', 'auto')
                ->where('move_mode', 'fly')
                ->where('last_location_world_uuid', '123e4567-e89b-12d3-a456-426614174000')
                ->where('last_location_x', 12.5)
                ->where('last_location_y', 64)
                ->where('last_location_z', -8.25)
                ->where('last_location_pitch', 30)
                ->where('last_location_yaw', 180)
                ->where('updated_at', $now->toISOString())
                ->etc()
            );

        $this->assertDatabaseHas(MinecraftPlayer::class, [
            'id' => $player->id,
            'alias' => 'new_alias',
            'nickname' => 'new_nickname',
            'muted' => true,
            'walk_speed' => 10.5,
            'fly_speed' => 11.5,
            'teleport_mode' => 'auto',
            'move_mode' => 'fly',
            'last_location_world_id' => MinecraftWorld::query()->where('uuid', '123e4567-e89b-12d3-a456-426614174000')->sole()->id,
            'last_location_x' => 12.5,
            'last_location_z' => -8.25,
        ]);
    });
});

it('clears nullable location fields when sent as null', function () {
    $player = MinecraftPlayer::factory()->create([
        'last_location_world_id' => MinecraftWorld::factory()->create(['uuid' => '123e4567-e89b-12d3-a456-426614174000']),
        'last_location_x' => 1.5,
    ]);

    $this->withServerToken()
        ->patchJson("http://api.localhost/v3/players/$player->uuid", [
            'last_location_world_uuid' => null,
            'last_location_x' => null,
        ])
        ->assertOk()
        ->assertJsonPath('last_location_world_uuid', null)
        ->assertJsonPath('last_location_x', null);

    $this->assertDatabaseHas(MinecraftPlayer::class, [
        'id' => $player->id,
        'last_location_world_id' => null,
        'last_location_x' => null,
    ]);
});

it('rejects a nickname longer than 100 characters', function () {
    $player = MinecraftPlayer::factory()->create(['nickname' => 'original']);

    $this->withServerToken()
        ->patchJson("http://api.localhost/v3/players/$player->uuid", [
            'nickname' => str_repeat('a', 101),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nickname' => 'The nickname may not be greater than 100 characters.']);

    expect($player->refresh()->nickname)->toBe('original');
});

it('validates game state modes', function (string $field, string $value) {
    $player = MinecraftPlayer::factory()->create();
    $original = $player->getRawOriginal($field);

    $this->withServerToken()
        ->patchJson("http://api.localhost/v3/players/$player->uuid", [
            $field => $value,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field => 'The selected '.str_replace('_', ' ', $field).' is invalid.']);

    expect($player->refresh()->getRawOriginal($field))->toBe($original);
})->with([
    'invalid teleport mode' => ['teleport_mode', 'instant'],
    'invalid move mode' => ['move_mode', 'sprint'],
]);

it('does not update missing fields', function () {
    $player = MinecraftPlayer::factory()->create([
        'walk_speed' => 1.5,
        'fly_speed' => 2.5,
    ]);
    $this->withServerToken()
        ->patchJson("http://api.localhost/v3/players/$player->uuid", [])
        ->assertOk()
        ->assertJson(fn (AssertableJson $json) => $json
            ->where('alias', $player->alias)
            ->where('nickname', $player->nickname)
            ->where('muted', (int) $player->muted)
            ->where('walk_speed', $player->walk_speed)
            ->where('fly_speed', $player->fly_speed)
            ->where('updated_at', $player->updated_at->toISOString())
            ->etc()
        );
});
