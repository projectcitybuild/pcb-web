<?php

use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerTeleport;
use App\Models\MinecraftWorld;
use App\Models\ServerToken;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function teleportEvent(array $overrides = []): array
{
    return array_replace_recursive([
        'id' => '0a1b2c3d-4e5f-4a6b-8c7d-8e9f0a1b2c3d',
        'player_uuid' => '069a79f4-44e9-4726-a5be-fca90e38aaf5',
        'from' => [
            'world_uuid' => '123e4567-e89b-12d3-a456-426614174000',
            'world_name' => 'survival',
            'x' => 10.5,
            'y' => 64,
            'z' => -20.25,
            'pitch' => 30,
            'yaw' => -90,
        ],
        'to' => [
            'world_uuid' => '7b1f3c9e-2a4d-4e8f-9c0b-1d2e3f4a5b6c',
            'world_name' => 'creative',
            'x' => 300,
            'y' => 70.5,
            'z' => 12,
            'pitch' => 0,
            'yaw' => 180,
        ],
        'teleported_at' => '2026-12-02T18:30:00.123+02:00',
    ], $overrides);
}

it('returns 401 without a server token', function () {
    MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']);

    $this->postJson('http://api.localhost/v3/server/ingest/teleports', ['teleports' => [teleportEvent()]])
        ->assertUnauthorized();

    $this->assertDatabaseCount(MinecraftPlayerTeleport::class, 0);
});

it('records both locations and the UTC time against the server of the token', function () {
    $player = MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']);
    $token = ServerToken::factory()->create();
    $from = MinecraftWorld::factory()->create(['uuid' => '123e4567-e89b-12d3-a456-426614174000']);

    $this->withServerToken($token)
        ->postJson('http://api.localhost/v3/server/ingest/teleports', ['teleports' => [teleportEvent()]])
        ->assertNoContent();

    $to = MinecraftWorld::query()->where('uuid', '7b1f3c9e-2a4d-4e8f-9c0b-1d2e3f4a5b6c')->sole();
    expect($to->name)->toBe('Unnamed world 7b1f3c9e-2a4d-4e8f-9c0b-1d2e3f4a5b6c');
    $this->assertDatabaseCount(MinecraftWorld::class, 2);
    $this->assertDatabaseHas(MinecraftPlayerTeleport::class, [
        'id' => '0a1b2c3d-4e5f-4a6b-8c7d-8e9f0a1b2c3d',
        'player_id' => $player->id,
        'server_id' => $token->server_id,
        'from_world_id' => $from->id,
        'from_world_name' => 'survival',
        'from_x' => 10.5,
        'from_y' => 64,
        'from_z' => -20.25,
        'from_pitch' => 30,
        'from_yaw' => -90,
        'to_world_id' => $to->id,
        'to_world_name' => 'creative',
        'to_x' => 300,
        'to_y' => 70.5,
        'to_z' => 12,
        'to_pitch' => 0,
        'to_yaw' => 180,
        'teleported_at' => '2026-12-02 16:30:00.123',
    ]);
});

it('ignores a teleport that is sent again and records the new ones in the batch', function () {
    MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']);
    $token = ServerToken::factory()->create();
    $this->withServerToken($token)
        ->postJson('http://api.localhost/v3/server/ingest/teleports', ['teleports' => [teleportEvent()]])
        ->assertNoContent();

    $this->withServerToken($token)
        ->postJson('http://api.localhost/v3/server/ingest/teleports', ['teleports' => [
            teleportEvent(),
            teleportEvent(['id' => '1b2c3d4e-5f6a-4b7c-8d9e-0f1a2b3c4d5e']),
        ]])
        ->assertNoContent();

    $this->assertDatabaseCount(MinecraftPlayerTeleport::class, 2);
});

it('returns 422 and records nothing when any teleport in the batch is invalid', function (array $overrides, string $invalidField) {
    MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']);

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/ingest/teleports', ['teleports' => [
            teleportEvent(),
            teleportEvent(['id' => '1b2c3d4e-5f6a-4b7c-8d9e-0f1a2b3c4d5e', ...$overrides]),
        ]])
        ->assertInvalid([$invalidField]);

    $this->assertDatabaseCount(MinecraftPlayerTeleport::class, 0);
})->with([
    'malformed id' => [['id' => 'not-a-uuid'], 'teleports.1.id'],
    'malformed player' => [['player_uuid' => 'not-a-uuid'], 'teleports.1.player_uuid'],
    'unknown player' => [['player_uuid' => 'b50ad385-829d-4141-a216-7e7d7539ba7f'], 'teleports.1.player_uuid'],
    'malformed origin world' => [['from' => ['world_uuid' => 'survival']], 'teleports.1.from.world_uuid'],
    'malformed destination coordinate' => [['to' => ['x' => 'east']], 'teleports.1.to.x'],
    'missing destination' => [['to' => null], 'teleports.1.to'],
    'malformed time' => [['teleported_at' => 'yesterday-ish'], 'teleports.1.teleported_at'],
]);
