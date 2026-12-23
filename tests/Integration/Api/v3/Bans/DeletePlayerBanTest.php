<?php

namespace Tests\Integration\Api\v3\Bans\DeletePlayerBanTest;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftEventBus\Events\MinecraftUuidBanned;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use App\Models\ServerToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Support\ApiBanRequests;

uses(ApiBanRequests::class);

it('returns 401 without a server token', function () {
    $ban = GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory())->create();

    $this->deleteJson("http://api.localhost/v3/bans/uuid/{$ban->id}")->assertUnauthorized();

    $this->assertModelExists($ban);
});

it('returns 404 for an unknown ban', function () {
    $this->withServerToken()
        ->deleteJson('http://api.localhost/v3/bans/uuid/123')
        ->assertNotFound();

    $this->assertDatabaseCount('minecraft_server_ban_states', 0);
});

it('deletes a ban and records the player as unbanned on every server', function () {
    $firstServerToken = ServerToken::factory()->create();
    $secondServerToken = ServerToken::factory()->create();
    $banned = MinecraftPlayer::factory()->create();
    $ban = GamePlayerBan::factory()->bannedPlayer($banned)->create();
    Event::fake([MinecraftUuidBanned::class]);

    $this->withServerToken($firstServerToken)
        ->deleteJson("http://api.localhost/v3/bans/uuid/{$ban->id}")
        ->assertOk()
        ->assertExactJson([]);

    $this->assertModelMissing($ban);
    $states = DB::table('minecraft_server_ban_states')
        ->where('banned_uuid', (new MinecraftUUID($banned->uuid))->full())
        ->orderBy('server_id')
        ->get();
    expect($states->pluck('server_id')->all())->toBe([$firstServerToken->server_id, $secondServerToken->server_id])
        ->and($states->pluck('is_banned')->map(fn ($isBanned) => (bool) $isBanned)->all())->toBe([false, false]);
    Event::assertNotDispatched(MinecraftUuidBanned::class);
});

it('keeps a server ban tombstone so an older ban event is ignored after deletion', function () {
    $serverToken = ServerToken::factory()->create();
    $banned = MinecraftPlayer::factory()->create();
    Event::fake([MinecraftUuidBanned::class]);
    $banPayload = [
        'banned_uuid' => $banned->uuid,
        'banned_alias' => $banned->alias,
        'reason' => 'Server ban',
        'state_version' => 1,
    ];
    $this->postBanState($serverToken, 'ban.create', $banPayload)->assertJsonPath('status', 'applied');
    $ban = GamePlayerBan::query()->sole();

    $this->withServerToken($serverToken)->deleteJson("http://api.localhost/v3/bans/uuid/{$ban->id}")->assertOk();

    $this->postBanState($serverToken, 'ban.create', [...$banPayload, 'reason' => 'Late duplicate'])
        ->assertOk()
        ->assertJsonPath('status', 'stale')
        ->assertJsonPath('is_banned', false);
    $this->assertDatabaseCount(GamePlayerBan::tableName(), 0);
});

it('keeps the player banned when deleting an old ban while another ban is active', function () {
    $serverToken = ServerToken::factory()->create();
    $banned = MinecraftPlayer::factory()->create();
    $oldBan = GamePlayerBan::factory()->bannedPlayer($banned)->inactive()->create();
    GamePlayerBan::factory()->bannedPlayer($banned)->create();

    $this->withServerToken($serverToken)
        ->deleteJson("http://api.localhost/v3/bans/uuid/{$oldBan->id}")
        ->assertOk();

    $this->assertModelMissing($oldBan);
    expect((bool) DB::table('minecraft_server_ban_states')->sole()->is_banned)->toBeTrue();
});
