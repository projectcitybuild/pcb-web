<?php

use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;
use App\Models\ServerToken;

it('rejects requests without a server token', function () {
    $this->postJson('http://api.localhost/v3/server/players/online', ['uuids' => []])
        ->assertUnauthorized();
});

it('rejects an invalid Minecraft UUID with 422', function () {
    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/players/online', ['uuids' => ['invalid']])
        ->assertInvalid(['uuids.0']);
});

it('keeps reported players online and opens a session for players without one', function () {
    $this->travelTo('2026-12-21 10:05:00');
    $serverToken = ServerToken::factory()->create();
    $playerWithSession = MinecraftPlayer::factory()->create();
    $playerWithoutSession = MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']);
    $session = MinecraftPlayerSession::create([
        'player_id' => $playerWithSession->id,
        'server_id' => $serverToken->server_id,
        'starts_at' => '2026-12-21 10:00:00',
        'last_seen_at' => '2026-12-21 10:04:00',
    ]);

    $this->withServerToken($serverToken)
        ->postJson('http://api.localhost/v3/server/players/online', [
            'uuids' => [
                $playerWithSession->uuid,
                '069a79f4-44e9-4726-a5be-fca90e38aaf5',
                '853c80ef3c3749fdaa49938b674adae6',
            ],
        ])
        ->assertOk();

    expect($session->refresh()->last_seen_at->toDateTimeString())->toBe('2026-12-21 10:05:00');
    $this->assertDatabaseCount(MinecraftPlayerSession::class, 2);
    $this->assertDatabaseHas(MinecraftPlayerSession::class, [
        'player_id' => $playerWithoutSession->id,
        'server_id' => $serverToken->server_id,
        'starts_at' => '2026-12-21 10:05:00',
        'last_seen_at' => '2026-12-21 10:05:00',
        'ends_at' => null,
    ]);
});

it('does not close or refresh the sessions of players that are not reported', function () {
    $this->travelTo('2026-12-21 10:05:00');
    $serverToken = ServerToken::factory()->create();
    $otherServerToken = ServerToken::factory()->create();
    $player = MinecraftPlayer::factory()->create();
    $unreportedSession = MinecraftPlayerSession::create([
        'player_id' => $player->id,
        'server_id' => $serverToken->server_id,
        'starts_at' => '2026-12-21 10:00:00',
        'last_seen_at' => '2026-12-21 10:04:00',
    ]);
    $otherServerSession = MinecraftPlayerSession::create([
        'player_id' => MinecraftPlayer::factory()->create()->id,
        'server_id' => $otherServerToken->server_id,
        'starts_at' => '2026-12-21 10:00:00',
        'last_seen_at' => '2026-12-21 10:04:00',
    ]);

    $this->withServerToken($serverToken)
        ->postJson('http://api.localhost/v3/server/players/online', ['uuids' => []])
        ->assertOk();

    expect($unreportedSession->refresh())
        ->ends_at->toBeNull()
        ->last_seen_at->toDateTimeString()->toBe('2026-12-21 10:04:00')
        ->and($otherServerSession->refresh()->last_seen_at->toDateTimeString())->toBe('2026-12-21 10:04:00');
});
