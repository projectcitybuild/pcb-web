<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerTeleport;
use App\Models\MinecraftWorld;
use App\Models\Server;
use App\Models\ServerToken;

describe('index', function () {
    it('returns 401 without a server token', function () {
        $player = MinecraftPlayer::factory()->create();

        $this->getJson("http://api.localhost/v3/players/{$player->uuid}/teleports")
            ->assertUnauthorized();
    });

    it('returns 404 when the player does not exist', function () {
        $uuid = MinecraftUUID::random()->trimmed();

        $this->withServerToken()
            ->getJson("http://api.localhost/v3/players/{$uuid}/teleports")
            ->assertNotFound();
    });

    it('lists the newest teleports first, including those within the same second', function () {
        $player = MinecraftPlayer::factory()->create();
        $token = ServerToken::factory()->create();
        [$middle, $newest, $oldest] = MinecraftPlayerTeleport::factory()
            ->for($player, 'player')
            ->for($token->server, 'server')
            ->count(3)
            ->sequence(
                ['teleported_at' => '2026-12-02 16:30:00.200'],
                ['teleported_at' => '2026-12-02 16:30:00.300'],
                ['teleported_at' => '2026-12-02 16:30:00.100'],
            )
            ->create();

        $this->withServerToken($token)
            ->getJson("http://api.localhost/v3/players/{$player->uuid}/teleports?page_size=2")
            ->assertOk()
            ->assertJsonPath('total', 3)
            ->assertJsonPath('data.*.id', [$newest->id, $middle->id]);
        $this->withServerToken($token)
            ->getJson("http://api.localhost/v3/players/{$player->uuid}/teleports?page_size=2&page=2")
            ->assertOk()
            ->assertJsonPath('data.*.id', [$oldest->id]);
    });

    it('does not list teleports of other players or on other servers', function () {
        $player = MinecraftPlayer::factory()->create();
        $token = ServerToken::factory()->create();
        MinecraftPlayerTeleport::factory()->for($token->server, 'server')->create();
        MinecraftPlayerTeleport::factory()->for($player, 'player')->for(Server::factory(), 'server')->create();

        $this->withServerToken($token)
            ->getJson("http://api.localhost/v3/players/{$player->uuid}/teleports")
            ->assertOk()
            ->assertJsonPath('total', 0);
    });
});

describe('show', function () {
    it('returns 401 without a server token', function () {
        $teleport = MinecraftPlayerTeleport::factory()->create();

        $this->getJson("http://api.localhost/v3/players/{$teleport->player->uuid}/teleports/{$teleport->id}")
            ->assertUnauthorized();
    });

    it('returns both locations of the teleport', function () {
        $token = ServerToken::factory()->create();
        $teleport = MinecraftPlayerTeleport::factory()->for($token->server, 'server')->create([
            'from_world_id' => MinecraftWorld::factory()->create(['uuid' => '123e4567-e89b-12d3-a456-426614174000']),
            'from_world_name' => 'survival',
            'from_x' => 10.5,
            'from_y' => 64.5,
            'from_z' => -20.25,
            'from_pitch' => 30.5,
            'from_yaw' => -90.5,
            'to_world_id' => MinecraftWorld::factory()->create(['uuid' => '7b1f3c9e-2a4d-4e8f-9c0b-1d2e3f4a5b6c']),
            'to_world_name' => 'creative',
            'to_x' => 300.5,
            'to_y' => 70.5,
            'to_z' => 12.5,
            'to_pitch' => 1.5,
            'to_yaw' => 179.5,
            'teleported_at' => '2026-12-02 16:30:00.123',
        ]);

        $this->withServerToken($token)
            ->getJson("http://api.localhost/v3/players/{$teleport->player->uuid}/teleports/{$teleport->id}")
            ->assertOk()
            ->assertExactJson([
                'id' => $teleport->id,
                'from' => [
                    'world_uuid' => '123e4567-e89b-12d3-a456-426614174000',
                    'world_name' => 'survival',
                    'x' => 10.5,
                    'y' => 64.5,
                    'z' => -20.25,
                    'pitch' => 30.5,
                    'yaw' => -90.5,
                ],
                'to' => [
                    'world_uuid' => '7b1f3c9e-2a4d-4e8f-9c0b-1d2e3f4a5b6c',
                    'world_name' => 'creative',
                    'x' => 300.5,
                    'y' => 70.5,
                    'z' => 12.5,
                    'pitch' => 1.5,
                    'yaw' => 179.5,
                ],
                'teleported_at' => '2026-12-02T16:30:00.123000Z',
            ]);
    });

    it('returns 404 for a teleport of another player', function () {
        $player = MinecraftPlayer::factory()->create();
        $token = ServerToken::factory()->create();
        $teleport = MinecraftPlayerTeleport::factory()->for($token->server, 'server')->create();

        $this->withServerToken($token)
            ->getJson("http://api.localhost/v3/players/{$player->uuid}/teleports/{$teleport->id}")
            ->assertNotFound();
    });

    it('returns 404 for a teleport on another server', function () {
        $teleport = MinecraftPlayerTeleport::factory()->create();

        $this->withServerToken()
            ->getJson("http://api.localhost/v3/players/{$teleport->player->uuid}/teleports/{$teleport->id}")
            ->assertNotFound();
    });
});
