<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;
use App\Models\ServerToken;

it('rejects requests without a server token', function () {
    $player = MinecraftPlayer::factory()->create();

    $this->postJson('http://api.localhost/v3/server/connection/start', ['uuid' => $player->uuid])
        ->assertUnauthorized();

    $this->assertDatabaseCount(MinecraftPlayerSession::class, 0);
});

it('returns 404 for an unknown player', function () {
    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/connection/start', ['uuid' => MinecraftUUID::random()->trimmed()])
        ->assertNotFound();

    $this->assertDatabaseCount(MinecraftPlayerSession::class, 0);
});

it('opens a session on the server that the player joined', function () {
    $this->travelTo('2026-12-21 10:00:00');
    $serverToken = ServerToken::factory()->create();
    $player = MinecraftPlayer::factory()->create();

    $this->withServerToken($serverToken)
        ->postJson('http://api.localhost/v3/server/connection/start', ['uuid' => $player->uuid])
        ->assertOk();

    $this->assertDatabaseHas(MinecraftPlayerSession::class, [
        'player_id' => $player->id,
        'server_id' => $serverToken->server_id,
        'starts_at' => '2026-12-21 10:00:00',
        'last_seen_at' => '2026-12-21 10:00:00',
        'ends_at' => null,
        'seconds' => null,
    ]);
});

it('keeps one open session when the server reports the join again', function () {
    $this->travelTo('2026-12-21 10:00:00');
    $serverToken = ServerToken::factory()->create();
    $player = MinecraftPlayer::factory()->create();
    $this->withServerToken($serverToken)
        ->postJson('http://api.localhost/v3/server/connection/start', ['uuid' => $player->uuid]);

    $this->travelTo('2026-12-21 10:01:00');
    $this->withServerToken($serverToken)
        ->postJson('http://api.localhost/v3/server/connection/start', ['uuid' => $player->uuid])
        ->assertOk();

    $this->assertDatabaseCount(MinecraftPlayerSession::class, 1);
    $this->assertDatabaseHas(MinecraftPlayerSession::class, [
        'starts_at' => '2026-12-21 10:00:00',
        'last_seen_at' => '2026-12-21 10:01:00',
    ]);
});
