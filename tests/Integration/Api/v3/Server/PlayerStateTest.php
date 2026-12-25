<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Models\GameIPBan;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerIp;

const PLAYER_STATE_URL = 'http://api.localhost/v3/server/players/state';

it('rejects requests without a server token', function () {
    $this->postJson(PLAYER_STATE_URL, ['uuid' => MinecraftPlayer::factory()->create()->uuid])->assertUnauthorized();
});

it('returns the same player data as a connection, but does not record a connection', function () {
    $player = MinecraftPlayer::factory()->create([
        'last_connected_at' => '2026-12-01 10:00:00',
        'last_seen_at' => '2026-12-01 11:00:00',
    ]);
    $before = $player->fresh()->getAttributes();
    $request = ['uuid' => $player->uuid, 'ip' => '203.0.113.9'];

    $state = $this->withServerToken()->postJson(PLAYER_STATE_URL, $request)->assertOk()->json();

    expect($player->fresh()->getAttributes())->toBe($before)
        ->and(MinecraftPlayerIp::count())->toBe(0);

    $authorization = $this->postJson('http://api.localhost/v3/server/connection/authorize', $request)->json();
    // A connection changes these times
    unset($state['player']['player']['last_connected_at'], $state['player']['player']['last_seen_at']);
    unset($authorization['player']['player']['last_connected_at'], $authorization['player']['player']['last_seen_at']);
    expect($state)->toBe($authorization);
});

it('returns the active ban, so that the server can kick the player', function () {
    $player = MinecraftPlayer::factory()->create();
    $ban = GamePlayerBan::factory()->bannedPlayer($player)->create();

    $this->withServerToken()->postJson(PLAYER_STATE_URL, ['uuid' => $player->uuid])
        ->assertJsonPath('bans.uuid.id', $ban->id)
        ->assertJsonPath('player', null);
});

it('returns the ban of the IP address that the player is online from', function () {
    $player = MinecraftPlayer::factory()->create();
    $ban = GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->create(['ip_address' => '203.0.113.9']);

    $this->withServerToken()->postJson(PLAYER_STATE_URL, ['uuid' => $player->uuid, 'ip' => '203.0.113.9'])
        ->assertJsonPath('bans.ip.id', $ban->id);
    $this->postJson(PLAYER_STATE_URL, ['uuid' => $player->uuid, 'ip' => '203.0.113.10'])
        ->assertJsonPath('bans', null);
});

it('does not create a player who does not exist', function () {
    $this->withServerToken()
        ->postJson(PLAYER_STATE_URL, ['uuid' => MinecraftUUID::random()->trimmed()])
        ->assertNotFound();

    expect(MinecraftPlayer::count())->toBe(0);
});
