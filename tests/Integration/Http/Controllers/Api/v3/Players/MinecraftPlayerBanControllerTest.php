<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;

it('lists every ban for the player', function () {
    $this->travelTo('2026-06-01 12:00:00');
    $player = MinecraftPlayer::factory()->create(['alias' => 'Banned']);
    $activeBan = GamePlayerBan::factory()->bannedPlayer($player)->create([
        'reason' => 'Griefing',
        'expires_at' => null,
    ]);
    $liftedBan = GamePlayerBan::factory()->bannedPlayer($player)->inactive()->create([
        'reason' => 'Spam',
    ]);
    GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory())->create();

    $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$player->uuid}/bans")
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.id', $activeBan->id)
        ->assertJsonPath('0.banned_player_id', $player->id)
        ->assertJsonPath('0.reason', 'Griefing')
        ->assertJsonPath('0.unbanned_at', null)
        ->assertJsonPath('1.id', $liftedBan->id)
        ->assertJsonPath('1.reason', 'Spam')
        ->assertJsonPath('1.unban_type', 'manual')
        ->assertJsonPath('1.unbanned_at', '2026-05-31T12:00:00.000000Z');
});

it('lists only active bans when requested', function () {
    $this->travelTo('2026-06-01 12:00:00');
    $player = MinecraftPlayer::factory()->create();
    $activeBan = GamePlayerBan::factory()->bannedPlayer($player)->create([
        'expires_at' => '2026-06-10 00:00:00',
    ]);
    GamePlayerBan::factory()->bannedPlayer($player)->inactive()->create();
    GamePlayerBan::factory()->bannedPlayer($player)->create([
        'expires_at' => '2026-05-20 00:00:00',
    ]);

    $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$player->uuid}/bans?only_active=1")
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $activeBan->id);
});

it('returns an empty list for an unknown player', function () {
    $uuid = MinecraftUUID::random()->trimmed();

    $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$uuid}/bans")
        ->assertOk()
        ->assertExactJson([]);
});

it('rejects a non-boolean only_active flag', function () {
    $player = MinecraftPlayer::factory()->create();

    $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$player->uuid}/bans?only_active=maybe")
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['only_active' => 'The only active field must be true or false.']);
});

it('rejects an invalid Minecraft UUID', function () {
    $this->withServerToken()
        ->getJson('http://api.localhost/v3/players/invalid/bans')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['uuid' => 'Invalid Minecraft UUID format']);
});
