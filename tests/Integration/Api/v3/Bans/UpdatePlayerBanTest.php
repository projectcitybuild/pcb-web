<?php

namespace Tests\Integration\Api\v3\Bans\UpdatePlayerBanTest;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftBans\Data\UnbanType;
use App\Domains\MinecraftEventBus\Events\MinecraftUuidBanned;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use App\Models\ServerToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Support\ApiBanRequests;

uses(ApiBanRequests::class);

it('returns 401 without a server token', function () {
    $ban = GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory())->create(['reason' => 'Original']);

    $this->putJson("http://api.localhost/v3/bans/uuid/{$ban->id}", ['reason' => 'Changed'])
        ->assertUnauthorized();

    expect($ban->refresh()->reason)->toBe('Original');
});

describe('validation', function () {
    it('requires the ban fields', function () {
        $this->withServerToken()
            ->putJson('http://api.localhost/v3/bans/uuid/1', [])
            ->assertInvalid([
                'banned_uuid' => 'The banned uuid field is required.',
                'banned_alias' => 'The banned alias field is required.',
                'reason' => 'The reason field is required.',
                'created_at' => 'The created at field is required.',
            ]);
    });

    it('rejects an invalid :dataset', function (string $field, string $value, string $message) {
        $this->withServerToken()
            ->putJson('http://api.localhost/v3/bans/uuid/1', [
                'banned_uuid' => MinecraftUUID::random()->trimmed(),
                'banned_alias' => 'Griefer',
                'reason' => 'Griefing',
                'created_at' => '2026-01-01T00:00:00+00:00',
                $field => $value,
            ])
            ->assertInvalid([$field => $message]);
    })->with([
        'banned_uuid' => ['banned_uuid', 'not-a-uuid', 'not-a-uuid is not a valid Minecraft UUID'],
        'unbanner_uuid' => ['unbanner_uuid', 'not-a-uuid', 'not-a-uuid is not a valid Minecraft UUID'],
        'expires_at' => ['expires_at', 'not-a-date', 'The expires at is not a valid date.'],
        'created_at' => ['created_at', 'not-a-date', 'The created at is not a valid date.'],
        'unban_type' => ['unban_type', 'forgiven', 'The selected unban type is invalid.'],
    ]);
});

it('returns 404 for an unknown ban', function () {
    Event::fake([MinecraftUuidBanned::class]);

    $this->withServerToken()
        ->putJson('http://api.localhost/v3/bans/uuid/123', [
            'banned_uuid' => MinecraftUUID::random()->trimmed(),
            'banned_alias' => 'Griefer',
            'reason' => 'Griefing',
            'created_at' => '2026-01-01T00:00:00+00:00',
        ])
        ->assertNotFound();

    $this->assertDatabaseCount(GamePlayerBan::tableName(), 0);
    $this->assertDatabaseCount('minecraft_server_ban_states', 0);
    Event::assertNotDispatched(MinecraftUuidBanned::class);
});

it('updates every field of a ban and returns it', function () {
    $this->travelTo('2026-03-01 12:00:00');
    $ban = GamePlayerBan::factory()
        ->bannedPlayer(MinecraftPlayer::factory())
        ->bannedBy(MinecraftPlayer::factory())
        ->create();
    $newBanned = MinecraftPlayer::factory()->create();
    $newBanner = MinecraftPlayer::factory()->create();
    $newUnbanner = MinecraftPlayer::factory()->create();
    Event::fake([MinecraftUuidBanned::class]);

    $response = $this->withServerToken()->putJson("http://api.localhost/v3/bans/uuid/{$ban->id}", [
        'banned_uuid' => $newBanned->uuid,
        'banned_alias' => 'RenamedGriefer',
        'banner_uuid' => $newBanner->uuid,
        'banner_alias' => $newBanner->alias,
        'reason' => 'Updated reason',
        'additional_info' => 'Updated info',
        'expires_at' => '2026-04-01T00:00:00+00:00',
        'created_at' => '2026-02-01T00:00:00+00:00',
        'unbanned_at' => '2026-03-01T11:00:00+00:00',
        'unbanner_uuid' => $newUnbanner->uuid,
        'unbanner_alias' => $newUnbanner->alias,
        'unban_type' => 'manual',
    ]);

    $response->assertOk()->assertExactJson([
        'id' => $ban->id,
        'banned_player_id' => $newBanned->id,
        'banned_alias_at_time' => 'RenamedGriefer',
        'banner_player_id' => $newBanner->id,
        'reason' => 'Updated reason',
        'additional_info' => 'Updated info',
        'expires_at' => '2026-04-01T00:00:00.000000Z',
        'created_at' => '2026-02-01T00:00:00.000000Z',
        'updated_at' => '2026-03-01T12:00:00.000000Z',
        'unbanned_at' => '2026-03-01T11:00:00.000000Z',
        'unbanner_player_id' => $newUnbanner->id,
        'unban_type' => 'manual',
    ]);
    $this->assertDatabaseHas(GamePlayerBan::tableName(), [
        'id' => $ban->id,
        'banned_player_id' => $newBanned->id,
        'banner_player_id' => $newBanner->id,
        'unbanner_player_id' => $newUnbanner->id,
        'reason' => 'Updated reason',
        'unban_type' => UnbanType::MANUAL->value,
    ]);
    Event::assertDispatched(MinecraftUuidBanned::class, fn (MinecraftUuidBanned $event) => $event->ban->is($ban));
});

it('records an unban in the ban state of every server', function () {
    $this->travelTo('2026-03-01 12:00:00');
    $firstServerToken = ServerToken::factory()->create();
    $secondServerToken = ServerToken::factory()->create();
    $banned = MinecraftPlayer::factory()->create();
    $ban = GamePlayerBan::factory()->bannedPlayer($banned)->create();
    Event::fake([MinecraftUuidBanned::class]);

    $this->withServerToken($firstServerToken)->putJson("http://api.localhost/v3/bans/uuid/{$ban->id}", [
        'banned_uuid' => $banned->uuid,
        'banned_alias' => $banned->alias,
        'reason' => 'Unbanned on appeal',
        'created_at' => '2026-02-01T00:00:00+00:00',
        'unbanned_at' => '2026-03-01T12:00:00+00:00',
        'unban_type' => 'manual',
    ])->assertOk();

    $states = DB::table('minecraft_server_ban_states')->orderBy('server_id')->get();
    expect($states)->toHaveCount(2)
        ->and($states->pluck('server_id')->all())->toBe([$firstServerToken->server_id, $secondServerToken->server_id])
        ->and($states->pluck('is_banned')->map(fn ($isBanned) => (bool) $isBanned)->all())->toBe([false, false])
        ->and($states->every(fn ($state) => $state->state_version % 2 === 1))->toBeTrue()
        ->and($states->every(fn ($state) => $state->payload_hash === null && $state->response_body === null))->toBeTrue();
});

it('marks both players in the ban state when the banned UUID changes', function () {
    $serverToken = ServerToken::factory()->create();
    $originalPlayer = MinecraftPlayer::factory()->create();
    $replacementUuid = MinecraftUUID::random();
    $ban = GamePlayerBan::factory()->bannedPlayer($originalPlayer)->create();
    Event::fake([MinecraftUuidBanned::class]);

    $this->withServerToken($serverToken)->putJson("http://api.localhost/v3/bans/uuid/{$ban->id}", [
        'banned_uuid' => $replacementUuid->trimmed(),
        'banned_alias' => 'Replacement',
        'reason' => 'Wrong player banned',
        'created_at' => '2026-02-01T00:00:00+00:00',
    ])->assertOk();

    $originalState = DB::table('minecraft_server_ban_states')->where('banned_uuid', (new MinecraftUUID($originalPlayer->uuid))->full())->sole();
    $replacementState = DB::table('minecraft_server_ban_states')->where('banned_uuid', $replacementUuid->full())->sole();
    expect((bool) $originalState->is_banned)->toBeFalse()
        ->and((bool) $replacementState->is_banned)->toBeTrue();
    expect($ban->refresh()->bannedPlayer->alias)->toBe('Replacement');
});

it('advances the server state to the next odd version after a server-sent :dataset version', function (int $serverVersion, int $expectedVersion) {
    $serverToken = ServerToken::factory()->create();
    $banned = MinecraftPlayer::factory()->create();
    Event::fake([MinecraftUuidBanned::class]);
    $this->postBanState($serverToken, 'ban.create', [
        'banned_uuid' => $banned->uuid,
        'banned_alias' => $banned->alias,
        'reason' => 'Server ban',
        'state_version' => $serverVersion,
    ])->assertJsonPath('status', 'applied');
    $ban = GamePlayerBan::query()->sole();

    $this->withServerToken($serverToken)->putJson("http://api.localhost/v3/bans/uuid/{$ban->id}", [
        'banned_uuid' => $banned->uuid,
        'banned_alias' => $banned->alias,
        'reason' => 'Edited',
        'created_at' => '2026-02-01T00:00:00+00:00',
    ])->assertOk();

    $state = DB::table('minecraft_server_ban_states')->sole();
    expect($state->state_version)->toBe($expectedVersion)
        ->and((bool) $state->is_banned)->toBeTrue();
})->with([
    'even' => [9_000_000_000_000_000, 9_000_000_000_000_001],
    'odd' => [9_000_000_000_000_001, 9_000_000_000_000_003],
]);
