<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;

it('rejects requests without a server token', function () {
    $player = MinecraftPlayer::factory()->create(['play_time' => 0]);

    $this->postJson('http://api.localhost/v3/server/connection/end', [
        'uuid' => $player->uuid,
        'session_seconds' => 30,
    ])->assertUnauthorized();

    expect($player->refresh()->play_time)->toBe(0);
});

it('rejects an invalid Minecraft UUID with 422', function () {
    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/connection/end', [
            'uuid' => 'invalid',
            'session_seconds' => 0,
        ])
        ->assertInvalid(['uuid']);
});

it('rejects a missing or negative session length with 422', function (?int $sessionSeconds) {
    $player = MinecraftPlayer::factory()->create(['play_time' => 0]);

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/connection/end', [
            'uuid' => $player->uuid,
            'session_seconds' => $sessionSeconds,
        ])
        ->assertInvalid(['session_seconds']);

    expect($player->refresh()->play_time)->toBe(0);
})->with(['missing' => null, 'negative' => -1]);

it('returns 404 for an unknown player', function () {
    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/connection/end', [
            'uuid' => MinecraftUUID::random()->trimmed(),
            'session_seconds' => 30,
        ])
        ->assertNotFound();

    $this->assertDatabaseCount(MinecraftPlayerSession::class, 0);
});

it('sets last_seen_at for a first-time player', function () {
    $this->travelTo('2026-12-21 10:00:00');
    $player = MinecraftPlayer::factory()->create(['last_seen_at' => null]);

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/connection/end', [
            'uuid' => $player->uuid,
            'session_seconds' => 0,
        ])
        ->assertOk();

    expect($player->refresh()->last_seen_at->toDateTimeString())->toBe('2026-12-21 10:00:00');
});

it('replaces an existing last_seen_at', function () {
    $this->travelTo('2026-12-21 10:00:00');
    $player = MinecraftPlayer::factory()->create(['last_seen_at' => '2026-12-14 10:00:00']);

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/connection/end', [
            'uuid' => $player->uuid,
            'session_seconds' => 0,
        ])
        ->assertOk();

    expect($player->refresh()->last_seen_at->toDateTimeString())->toBe('2026-12-21 10:00:00');
});

it('adds the session length to the existing play time', function () {
    $player = MinecraftPlayer::factory()->create(['play_time' => 100]);

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/connection/end', [
            'uuid' => $player->uuid,
            'session_seconds' => 30,
        ])
        ->assertOk();

    expect($player->refresh()->play_time)->toBe(130);
});

it('updates the last location from logout coordinates', function () {
    $player = MinecraftPlayer::factory()->create();

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/connection/end', [
            'uuid' => $player->uuid,
            'session_seconds' => 0,
            'world_uuid' => '123e4567-e89b-12d3-a456-426614174000',
            'x' => 12.5,
            'y' => 64,
            'z' => -8.25,
            'pitch' => 30,
            'yaw' => 180,
        ])
        ->assertOk();

    $player->refresh();
    expect([
        $player->last_location_world_uuid,
        $player->last_location_x,
        $player->last_location_y,
        $player->last_location_z,
        $player->last_location_pitch,
        $player->last_location_yaw,
    ])->toEqual([
        '123e4567-e89b-12d3-a456-426614174000',
        12.5,
        64.0,
        -8.25,
        30.0,
        180.0,
    ]);
});

it('keeps the previous location when logout coordinates are omitted', function () {
    $player = MinecraftPlayer::factory()->create([
        'last_location_world_uuid' => '123e4567-e89b-12d3-a456-426614174000',
        'last_location_x' => 1.5,
        'last_location_y' => 70,
        'last_location_z' => 3.25,
        'last_location_pitch' => 45,
        'last_location_yaw' => 90,
    ]);

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/connection/end', [
            'uuid' => $player->uuid,
            'session_seconds' => 0,
        ])
        ->assertOk();

    $player->refresh();
    expect([
        $player->last_location_world_uuid,
        $player->last_location_x,
        $player->last_location_y,
        $player->last_location_z,
        $player->last_location_pitch,
        $player->last_location_yaw,
    ])->toEqual([
        '123e4567-e89b-12d3-a456-426614174000',
        1.5,
        70.0,
        3.25,
        45.0,
        90.0,
    ]);
});

it('requires all logout coordinate values when any are provided', function () {
    $player = MinecraftPlayer::factory()->create();

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/connection/end', [
            'uuid' => $player->uuid,
            'session_seconds' => 0,
            'x' => 12.5,
        ])
        ->assertInvalid(['world_uuid', 'y', 'z', 'pitch', 'yaw']);

    $player->refresh();
    expect([
        $player->last_location_world_uuid,
        $player->last_location_x,
        $player->last_location_y,
        $player->last_location_z,
        $player->last_location_pitch,
        $player->last_location_yaw,
    ])->toEqual([null, null, null, null, null, null]);
});

it('does not record a session shorter than 20 seconds', function () {
    $player = MinecraftPlayer::factory()->create(['sessions' => 3, 'play_time' => 0]);

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/connection/end', [
            'uuid' => $player->uuid,
            'session_seconds' => 19,
        ])
        ->assertOk();

    $player->refresh();
    expect($player->sessions)->toBe(3)
        ->and($player->play_time)->toBe(19);
    $this->assertDatabaseCount(MinecraftPlayerSession::class, 0);
});

it('records a session of at least 20 seconds ending now', function () {
    $this->travelTo('2026-12-21 10:00:00');
    $player = MinecraftPlayer::factory()->create(['sessions' => 3]);

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/connection/end', [
            'uuid' => $player->uuid,
            'session_seconds' => 20,
        ])
        ->assertOk();

    expect($player->refresh()->sessions)->toBe(4);
    $this->assertDatabaseHas(MinecraftPlayerSession::class, [
        'player_id' => $player->id,
        'seconds' => 20,
        'starts_at' => '2026-12-21 09:59:40',
        'ends_at' => '2026-12-21 10:00:00',
    ]);
});
