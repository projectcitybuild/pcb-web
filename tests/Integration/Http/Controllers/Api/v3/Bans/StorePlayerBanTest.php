<?php

namespace Tests\Integration\Http\Controllers\Api\v3\Bans;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftBans\Data\CreatePlayerBan;
use App\Domains\MinecraftBans\Data\UnbanType;
use App\Domains\MinecraftBans\Data\UpdatePlayerBan;
use App\Domains\MinecraftBans\Events\MinecraftUuidBanned;
use App\Domains\MinecraftBans\Services\PlayerBanService;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use App\Models\ServerToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\Support\ApiBanRequests;

uses(ApiBanRequests::class);

const BAN_ENDPOINT = 'http://api.localhost/v3/server/ingest/bans';

/**
 * @return object{state_version: int, is_banned: int}|null
 */
function banState(ServerToken $serverToken, string $uuid): ?object
{
    return DB::table('minecraft_server_ban_states')
        ->where('server_id', $serverToken->server_id)
        ->where('banned_uuid', (new MinecraftUUID($uuid))->full())
        ->first();
}

describe('authentication', function () {
    it('returns 401 and records nothing without a server token', function () {
        Event::fake([MinecraftUuidBanned::class]);

        $this->postJson(BAN_ENDPOINT, [
            'event_id' => Str::uuid()->toString(),
            'event_type' => 'ban.create',
            'payload' => [
                'banned_uuid' => MinecraftUUID::random()->trimmed(),
                'banned_alias' => 'Griefer',
                'reason' => 'Griefing',
            ],
        ])->assertUnauthorized();

        $this->assertDatabaseCount(GamePlayerBan::tableName(), 0);
        $this->assertDatabaseCount('event_receipts', 0);
        Event::assertNotDispatched(MinecraftUuidBanned::class);
    });

    it('returns 401 for an unknown server token', function () {
        $this->withBearerToken('not-a-real-token')
            ->postJson(BAN_ENDPOINT, [])
            ->assertUnauthorized();
    });
});

describe('validation', function () {
    it('requires an event envelope', function () {
        $this->withServerToken()
            ->postJson(BAN_ENDPOINT, [
                'banned_uuid' => MinecraftUUID::random()->trimmed(),
                'banned_alias' => 'Griefer',
                'reason' => 'Griefing',
            ])
            ->assertInvalid([
                'event_id' => 'The event id field is required.',
                'event_type' => 'The event type field is required.',
                'payload' => 'The payload field is required.',
            ]);
    });

    it('rejects an event id that is not a UUID and an unknown event type', function () {
        $this->withServerToken()
            ->postJson(BAN_ENDPOINT, [
                'event_id' => 'evt_1',
                'event_type' => 'ban.delete',
                'payload' => ['banned_uuid' => MinecraftUUID::random()->trimmed()],
            ])
            ->assertInvalid([
                'event_id' => 'The event id must be a valid UUID.',
                'event_type' => 'The selected event type is invalid.',
            ]);
    });

    it('requires the ban fields of a ban.create payload', function () {
        $this->postBan(['unexpected' => 'value'])->assertInvalid([
            'banned_uuid' => 'The banned uuid field is required.',
            'banned_alias' => 'The banned alias field is required.',
            'reason' => 'The reason field is required.',
        ]);
    });

    it('rejects an invalid Minecraft UUID', function () {
        $this->postBan([
            'banned_uuid' => 'not-a-uuid',
            'banned_alias' => 'Griefer',
            'reason' => 'Griefing',
        ])->assertInvalid(['banned_uuid' => 'not-a-uuid is not a valid Minecraft UUID']);
    });

    it('rejects a ban.create payload with an invalid :dataset', function (string $field, mixed $value, string $message) {
        $this->postBan([
            'banned_uuid' => MinecraftUUID::random()->trimmed(),
            'banned_alias' => 'Griefer',
            'reason' => 'Griefing',
            $field => $value,
        ])->assertInvalid([$field => $message]);
    })->with([
        'expires_at' => ['expires_at', 'not-a-date', 'The expires at is not a valid date.'],
        'created_at' => ['created_at', 'not-a-date', 'The created at is not a valid date.'],
        'unban_type' => ['unban_type', 'forgiven', 'The selected unban type is invalid.'],
        'negative state_version' => ['state_version', -1, 'The state version must be at least 0.'],
    ]);

    it('requires the unban time and state version of a ban.unban payload', function () {
        $this->postBanState(ServerToken::factory()->create(), 'ban.unban', [
            'banned_uuid' => MinecraftUUID::random()->trimmed(),
            'banned_alias' => 'Griefer',
        ])->assertInvalid([
            'unbanned_at' => 'The unbanned at field is required.',
            'state_version' => 'The state version field is required.',
        ]);
    });

    it('records no receipt for a rejected event so a corrected retry is processed', function () {
        Event::fake([MinecraftUuidBanned::class]);
        $serverToken = ServerToken::factory()->create();
        $event = [
            'event_id' => Str::uuid()->toString(),
            'event_type' => 'ban.create',
            'payload' => [
                'banned_uuid' => MinecraftUUID::random()->trimmed(),
                'banned_alias' => 'Griefer',
            ],
        ];
        $this->withServerToken($serverToken)->postJson(BAN_ENDPOINT, $event)->assertUnprocessable();

        $this->withServerToken($serverToken)
            ->postJson(BAN_ENDPOINT, [...$event, 'payload' => [...$event['payload'], 'reason' => 'Griefing']])
            ->assertOk()
            ->assertJsonPath('reason', 'Griefing');

        $this->assertDatabaseCount(GamePlayerBan::tableName(), 1);
        $this->assertDatabaseCount('event_receipts', 1);
    });
});

describe('unversioned ban.create', function () {
    it('creates a ban for existing players and returns it', function () {
        $this->travelTo('2026-03-01 12:00:00');
        $banned = MinecraftPlayer::factory()->create(['alias' => 'Griefer']);
        $banner = MinecraftPlayer::factory()->create(['alias' => 'Moderator']);
        Event::fake([MinecraftUuidBanned::class]);

        $response = $this->postBan([
            'banned_uuid' => $banned->uuid,
            'banned_alias' => 'Griefer',
            'banner_uuid' => $banner->uuid,
            'banner_alias' => 'Moderator',
            'reason' => 'Griefing spawn',
            'additional_info' => 'Destroyed the fountain',
            'expires_at' => '2026-03-08T12:00:00+00:00',
            'created_at' => '2026-03-01T11:59:00+00:00',
        ]);

        $ban = GamePlayerBan::query()->sole();
        $response->assertOk()
            ->assertHeaderMissing('X-Server-Event-Replayed')
            ->assertExactJson([
                'id' => $ban->id,
                'banned_player_id' => $banned->id,
                'banned_alias_at_time' => 'Griefer',
                'banner_player_id' => $banner->id,
                'reason' => 'Griefing spawn',
                'additional_info' => 'Destroyed the fountain',
                'expires_at' => '2026-03-08T12:00:00.000000Z',
                'created_at' => '2026-03-01T11:59:00.000000Z',
                'updated_at' => '2026-03-01T12:00:00.000000Z',
                'unbanned_at' => null,
                'unbanner_player_id' => null,
                'unban_type' => null,
            ]);
        $this->assertDatabaseHas(GamePlayerBan::tableName(), [
            'id' => $ban->id,
            'banned_player_id' => $banned->id,
            'banner_player_id' => $banner->id,
            'reason' => 'Griefing spawn',
            'unbanned_at' => null,
        ]);
        Event::assertDispatched(MinecraftUuidBanned::class, fn (MinecraftUuidBanned $event) => $event->ban->is($ban));
    });

    it('bans a player again after their previous ban was lifted', function () {
        $serverToken = ServerToken::factory()->create();
        $banned = MinecraftPlayer::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);
        $this->postBanState($serverToken, 'ban.create', [
            'banned_uuid' => $banned->uuid,
            'banned_alias' => $banned->alias,
            'reason' => 'First ban',
        ])->assertOk();
        $firstBan = GamePlayerBan::query()->sole();
        app(PlayerBanService::class)->delete($firstBan->id);

        $this->postBanState($serverToken, 'ban.create', [
            'banned_uuid' => $banned->uuid,
            'banned_alias' => $banned->alias,
            'reason' => 'Second ban',
        ])
            ->assertOk()
            ->assertJsonPath('reason', 'Second ban');

        expect(GamePlayerBan::whereBannedPlayer($banned)->active()->sole()->reason)->toBe('Second ban')
            ->and((bool) banState($serverToken, $banned->uuid)->is_banned)->toBeTrue();
    });

    it('bans a player again after a lifted ban with a different payload', function () {
        $serverToken = ServerToken::factory()->create();
        $banned = MinecraftPlayer::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);
        $this->postBanState($serverToken, 'ban.create', [
            'banned_uuid' => $banned->uuid,
            'banned_alias' => $banned->alias,
            'reason' => 'Imported ban',
            'created_at' => '2026-01-01T10:00:00+00:00',
            'unbanned_at' => '2026-01-02T10:00:00+00:00',
        ])->assertOk();

        $this->postBanState($serverToken, 'ban.create', [
            'banned_uuid' => $banned->uuid,
            'banned_alias' => $banned->alias,
            'reason' => 'New ban',
        ])
            ->assertOk()
            ->assertJsonPath('reason', 'New ban');

        expect(GamePlayerBan::whereBannedPlayer($banned)->active()->sole()->reason)->toBe('New ban');
    });

    it('defaults the ban time to now and allows an anonymous banner', function () {
        $this->travelTo('2026-03-01 12:00:00');
        $banned = MinecraftPlayer::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);

        $this->postBan([
            'banned_uuid' => $banned->uuid,
            'banned_alias' => $banned->alias,
            'reason' => 'Console ban',
        ])
            ->assertOk()
            ->assertJsonPath('banner_player_id', null)
            ->assertJsonPath('created_at', '2026-03-01T12:00:00.000000Z');

        $this->assertDatabaseHas(GamePlayerBan::tableName(), [
            'banned_player_id' => $banned->id,
            'banner_player_id' => null,
        ]);
    });

    it('records the unban type of a ban that was already lifted', function () {
        $banned = MinecraftPlayer::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);

        $this->postBan([
            'banned_uuid' => $banned->uuid,
            'banned_alias' => $banned->alias,
            'reason' => 'Imported ban',
            'created_at' => '2026-01-01T10:00:00+00:00',
            'unbanned_at' => '2026-01-02T10:00:00+00:00',
            'unban_type' => UnbanType::MANUAL->value,
        ])->assertOk();

        expect(GamePlayerBan::whereBannedPlayer($banned)->sole()->unban_type)->toBe(UnbanType::MANUAL);
    });

    it('creates unknown banned and banner players with their aliases', function () {
        $bannedUuid = MinecraftUUID::random();
        $bannerUuid = MinecraftUUID::random();
        Event::fake([MinecraftUuidBanned::class]);

        $this->postBan([
            'banned_uuid' => $bannedUuid->full(),
            'banned_alias' => 'NewGriefer',
            'banner_uuid' => $bannerUuid->full(),
            'banner_alias' => 'NewModerator',
            'reason' => 'Griefing',
        ])->assertOk();

        $banned = MinecraftPlayer::whereUuid($bannedUuid)->sole();
        $banner = MinecraftPlayer::whereUuid($bannerUuid)->sole();
        expect($banned->alias)->toBe('NewGriefer')
            ->and($banner->alias)->toBe('NewModerator');
        $this->assertDatabaseHas(GamePlayerBan::tableName(), [
            'banned_player_id' => $banned->id,
            'banner_player_id' => $banner->id,
        ]);
    });

    it('returns 409 without recording the event when the player is already banned', function () {
        $player = MinecraftPlayer::factory()->create();
        $existingBan = GamePlayerBan::factory()->bannedPlayer($player)->create();
        $serverToken = ServerToken::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);

        $this->withServerToken($serverToken)
            ->postJson(BAN_ENDPOINT, [
                'event_id' => Str::uuid()->toString(),
                'event_type' => 'ban.create',
                'payload' => [
                    'banned_uuid' => $player->uuid,
                    'banned_alias' => $player->alias,
                    'reason' => 'Second ban',
                ],
            ])
            ->assertConflict()
            ->assertExactJson([
                'id' => 'already_banned',
                'message' => 'UUID already banned ('.$player->uuid.')',
            ]);

        expect(GamePlayerBan::query()->sole()->is($existingBan))->toBeTrue();
        $this->assertDatabaseCount('event_receipts', 0);
        expect(banState($serverToken, $player->uuid))->toBeNull();
        Event::assertNotDispatched(MinecraftUuidBanned::class);
    });

    it('allows a new ban when the previous ban expired yesterday', function () {
        $this->travelTo('2026-03-10 12:00:00');
        $player = MinecraftPlayer::factory()->create();
        GamePlayerBan::factory()->bannedPlayer($player)->create(['expires_at' => '2026-03-09 12:00:00']);
        Event::fake([MinecraftUuidBanned::class]);

        $this->postBan([
            'banned_uuid' => $player->uuid,
            'banned_alias' => $player->alias,
            'reason' => 'Repeat offence',
        ])->assertOk();

        $this->assertDatabaseCount(GamePlayerBan::tableName(), 2);
    });
});

describe('event idempotency', function () {
    it('replays the original ban with a replay header for a repeated event', function () {
        $serverToken = ServerToken::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);
        $event = [
            'event_id' => Str::uuid()->toString(),
            'event_type' => 'ban.create',
            'payload' => [
                'banned_uuid' => MinecraftUUID::random()->trimmed(),
                'banned_alias' => 'Griefer',
                'reason' => 'Griefing',
            ],
        ];
        $created = $this->withServerToken($serverToken)->postJson(BAN_ENDPOINT, $event)->assertOk();

        $replayed = $this->withServerToken($serverToken)->postJson(BAN_ENDPOINT, $event);

        $replayed->assertOk()
            ->assertHeader('X-Server-Event-Replayed', 'true')
            ->assertExactJson($created->json());
        $this->assertDatabaseCount(GamePlayerBan::tableName(), 1);
        $this->assertDatabaseCount('event_receipts', 1);
        Event::assertDispatchedTimes(MinecraftUuidBanned::class, 1);
    });

    it('treats a repeated event with reordered payload keys as a replay', function () {
        $serverToken = ServerToken::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);
        $eventId = Str::uuid()->toString();
        $uuid = MinecraftUUID::random()->trimmed();
        $this->withServerToken($serverToken)->postJson(BAN_ENDPOINT, [
            'event_id' => $eventId,
            'event_type' => 'ban.create',
            'payload' => ['banned_uuid' => $uuid, 'banned_alias' => 'Griefer', 'reason' => 'Griefing'],
        ])->assertOk();

        $this->withServerToken($serverToken)->postJson(BAN_ENDPOINT, [
            'payload' => ['reason' => 'Griefing', 'banned_alias' => 'Griefer', 'banned_uuid' => $uuid],
            'event_type' => 'ban.create',
            'event_id' => $eventId,
        ])
            ->assertOk()
            ->assertHeader('X-Server-Event-Replayed', 'true');

        $this->assertDatabaseCount(GamePlayerBan::tableName(), 1);
    });

    it('returns 409 and changes nothing when an event id is reused with a different payload', function () {
        $serverToken = ServerToken::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);
        $event = [
            'event_id' => Str::uuid()->toString(),
            'event_type' => 'ban.create',
            'payload' => [
                'banned_uuid' => MinecraftUUID::random()->trimmed(),
                'banned_alias' => 'Griefer',
                'reason' => 'Griefing',
            ],
        ];
        $this->withServerToken($serverToken)->postJson(BAN_ENDPOINT, $event)->assertOk();

        $this->withServerToken($serverToken)
            ->postJson(BAN_ENDPOINT, [...$event, 'payload' => [...$event['payload'], 'reason' => 'Different']])
            ->assertConflict()
            ->assertJsonPath('message', 'The event ID was already used with a different payload.');

        $this->assertDatabaseHas(GamePlayerBan::tableName(), ['reason' => 'Griefing']);
        $this->assertDatabaseCount(GamePlayerBan::tableName(), 1);
        Event::assertDispatchedTimes(MinecraftUuidBanned::class, 1);
    });

    it('scopes event ids to the sending server', function () {
        $firstServerToken = ServerToken::factory()->create();
        $secondServerToken = ServerToken::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);
        $eventId = Str::uuid()->toString();
        $this->withServerToken($firstServerToken)->postJson(BAN_ENDPOINT, [
            'event_id' => $eventId,
            'event_type' => 'ban.create',
            'payload' => ['banned_uuid' => MinecraftUUID::random()->trimmed(), 'banned_alias' => 'First', 'reason' => 'First'],
        ])->assertOk();

        $this->withServerToken($secondServerToken)->postJson(BAN_ENDPOINT, [
            'event_id' => $eventId,
            'event_type' => 'ban.create',
            'payload' => ['banned_uuid' => MinecraftUUID::random()->trimmed(), 'banned_alias' => 'Second', 'reason' => 'Second'],
        ])
            ->assertOk()
            ->assertHeaderMissing('X-Server-Event-Replayed')
            ->assertJsonPath('banned_alias_at_time', 'Second');

        $this->assertDatabaseCount(GamePlayerBan::tableName(), 2);
        $this->assertDatabaseCount('event_receipts', 2);
    });

    it('processes a retried event after an already-banned conflict is resolved', function () {
        $player = MinecraftPlayer::factory()->create();
        $existingBan = GamePlayerBan::factory()->bannedPlayer($player)->create();
        $serverToken = ServerToken::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);
        $event = [
            'event_id' => Str::uuid()->toString(),
            'event_type' => 'ban.create',
            'payload' => ['banned_uuid' => $player->uuid, 'banned_alias' => $player->alias, 'reason' => 'Retry'],
        ];
        $this->withServerToken($serverToken)->postJson(BAN_ENDPOINT, $event)->assertConflict();
        $existingBan->update(['unbanned_at' => now(), 'unban_type' => UnbanType::MANUAL->value]);

        $this->withServerToken($serverToken)->postJson(BAN_ENDPOINT, $event)
            ->assertOk()
            ->assertHeaderMissing('X-Server-Event-Replayed')
            ->assertJsonPath('reason', 'Retry');

        $this->assertDatabaseCount(GamePlayerBan::tableName(), 2);
        Event::assertDispatchedTimes(MinecraftUuidBanned::class, 1);
    });
});

describe('versioned ban state', function () {
    it('applies a versioned ban and wraps the created ban in the response', function () {
        $serverToken = ServerToken::factory()->create();
        $banned = MinecraftPlayer::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);

        $response = $this->postBanState($serverToken, 'ban.create', [
            'banned_uuid' => $banned->uuid,
            'banned_alias' => $banned->alias,
            'reason' => 'Versioned ban',
            'state_version' => 10,
        ]);

        $ban = GamePlayerBan::query()->sole();
        $response->assertOk()
            ->assertJsonPath('status', 'applied')
            ->assertJsonPath('state_version', 10)
            ->assertJsonPath('ban.id', $ban->id)
            ->assertJsonPath('ban.reason', 'Versioned ban');
        $state = banState($serverToken, $banned->uuid);
        expect($state->state_version)->toBe(10)
            ->and((bool) $state->is_banned)->toBeTrue();
        Event::assertDispatched(MinecraftUuidBanned::class, fn (MinecraftUuidBanned $event) => $event->ban->is($ban));
    });

    it('applies a versioned unban to the active ban', function () {
        $this->travelTo('2026-03-01 12:00:00');
        $serverToken = ServerToken::factory()->create();
        $banned = MinecraftPlayer::factory()->create();
        $unbanner = MinecraftPlayer::factory()->create();
        $ban = GamePlayerBan::factory()->bannedPlayer($banned)->create();

        $this->postBanState($serverToken, 'ban.unban', [
            'banned_uuid' => $banned->uuid,
            'banned_alias' => $banned->alias,
            'unbanned_at' => '2026-03-01T11:30:00+00:00',
            'unbanner_uuid' => $unbanner->uuid,
            'unbanner_alias' => $unbanner->alias,
            'state_version' => 2,
        ])
            ->assertOk()
            ->assertExactJson(['status' => 'applied', 'state_version' => 2]);

        $ban->refresh();
        expect($ban->unbanned_at->toIso8601String())->toBe('2026-03-01T11:30:00+00:00')
            ->and($ban->unbanner_player_id)->toBe($unbanner->id)
            ->and($ban->unban_type)->toBe(UnbanType::MANUAL);
        expect((bool) banState($serverToken, $banned->uuid)->is_banned)->toBeFalse();
    });

    it('records an unban tombstone when the player has no active ban', function () {
        $serverToken = ServerToken::factory()->create();
        $uuid = MinecraftUUID::random()->trimmed();

        $this->postBanState($serverToken, 'ban.unban', [
            'banned_uuid' => $uuid,
            'banned_alias' => 'NeverBanned',
            'unbanned_at' => now()->toIso8601String(),
            'state_version' => 2,
        ])
            ->assertOk()
            ->assertExactJson(['status' => 'applied', 'state_version' => 2]);

        $this->assertDatabaseCount(GamePlayerBan::tableName(), 0);
        $state = banState($serverToken, $uuid);
        expect($state->state_version)->toBe(2)
            ->and((bool) $state->is_banned)->toBeFalse();
    });

    it('ignores an older ban arriving after an unban tombstone', function () {
        $serverToken = ServerToken::factory()->create();
        $banned = MinecraftPlayer::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);
        $this->postBanState($serverToken, 'ban.unban', [
            'banned_uuid' => $banned->uuid,
            'banned_alias' => $banned->alias,
            'unbanned_at' => now()->toIso8601String(),
            'state_version' => 2,
        ])->assertOk();

        $this->postBanState($serverToken, 'ban.create', [
            'banned_uuid' => $banned->uuid,
            'banned_alias' => $banned->alias,
            'reason' => 'Delayed ban',
            'state_version' => 1,
        ])
            ->assertOk()
            ->assertExactJson(['status' => 'stale', 'state_version' => 2, 'is_banned' => false]);

        $this->assertDatabaseCount(GamePlayerBan::tableName(), 0);
        Event::assertNotDispatched(MinecraftUuidBanned::class);
        expect(banState($serverToken, $banned->uuid)->state_version)->toBe(2);
    });

    it('ignores a replayed older ban after the player was unbanned', function () {
        $serverToken = ServerToken::factory()->create();
        $banned = MinecraftPlayer::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);
        $banPayload = [
            'banned_uuid' => $banned->uuid,
            'banned_alias' => $banned->alias,
            'reason' => 'Version one ban',
            'state_version' => 1,
        ];
        $this->postBanState($serverToken, 'ban.create', $banPayload)->assertJsonPath('status', 'applied');
        $this->postBanState($serverToken, 'ban.unban', [
            'banned_uuid' => $banned->uuid,
            'banned_alias' => $banned->alias,
            'unbanned_at' => now()->toIso8601String(),
            'state_version' => 2,
        ])->assertJsonPath('status', 'applied');

        $this->postBanState($serverToken, 'ban.create', $banPayload)
            ->assertOk()
            ->assertExactJson(['status' => 'stale', 'state_version' => 2, 'is_banned' => false]);

        $ban = GamePlayerBan::query()->sole();
        expect($ban->unban_type)->toBe(UnbanType::MANUAL);
        Event::assertDispatchedTimes(MinecraftUuidBanned::class, 1);
    });

    it('applies a newer ban after an unban', function () {
        $serverToken = ServerToken::factory()->create();
        $banned = MinecraftPlayer::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);
        $this->postBanState($serverToken, 'ban.create', [
            'banned_uuid' => $banned->uuid, 'banned_alias' => $banned->alias, 'reason' => 'First', 'state_version' => 1,
        ])->assertJsonPath('status', 'applied');
        $this->postBanState($serverToken, 'ban.unban', [
            'banned_uuid' => $banned->uuid, 'banned_alias' => $banned->alias, 'unbanned_at' => now()->toIso8601String(), 'state_version' => 2,
        ])->assertJsonPath('status', 'applied');

        $this->postBanState($serverToken, 'ban.create', [
            'banned_uuid' => $banned->uuid, 'banned_alias' => $banned->alias, 'reason' => 'Second', 'state_version' => 3,
        ])
            ->assertOk()
            ->assertJsonPath('status', 'applied')
            ->assertJsonPath('ban.reason', 'Second');

        expect(GamePlayerBan::whereBannedPlayer($banned)->active()->sole()->reason)->toBe('Second');
        expect((bool) banState($serverToken, $banned->uuid)->is_banned)->toBeTrue();
    });

    it('returns the stored result for the same state version sent with a new event id', function () {
        $serverToken = ServerToken::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);
        $payload = [
            'banned_uuid' => MinecraftUUID::random()->trimmed(),
            'banned_alias' => 'Griefer',
            'reason' => 'Version replay',
            'state_version' => 1,
        ];
        $first = $this->postBanState($serverToken, 'ban.create', $payload)->assertOk();

        $second = $this->postBanState($serverToken, 'ban.create', [
            'state_version' => 1,
            'reason' => 'Version replay',
            'banned_alias' => 'Griefer',
            'banned_uuid' => $payload['banned_uuid'],
        ]);

        $second->assertOk()->assertExactJson($first->json());
        $this->assertDatabaseCount(GamePlayerBan::tableName(), 1);
        $this->assertDatabaseCount('minecraft_server_ban_states', 1);
        Event::assertDispatchedTimes(MinecraftUuidBanned::class, 1);
    });

    it('returns 409 when a state version is reused with a different :dataset', function (string $eventType, array $overrides) {
        $serverToken = ServerToken::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);
        $uuid = MinecraftUUID::random()->trimmed();
        $this->postBanState($serverToken, 'ban.create', [
            'banned_uuid' => $uuid, 'banned_alias' => 'Griefer', 'reason' => 'Original', 'state_version' => 1,
        ])->assertOk();

        $this->postBanState($serverToken, $eventType, [
            'banned_uuid' => $uuid, 'banned_alias' => 'Griefer', 'state_version' => 1, ...$overrides,
        ])
            ->assertConflict()
            ->assertJsonPath('message', 'The ban state version was already used with a different payload.');

        $this->assertDatabaseHas(GamePlayerBan::tableName(), ['reason' => 'Original', 'unbanned_at' => null]);
        $this->assertDatabaseCount(GamePlayerBan::tableName(), 1);
        expect((bool) banState($serverToken, $uuid)->is_banned)->toBeTrue();
    })->with([
        'payload' => ['ban.create', ['reason' => 'Different']],
        'event type' => ['ban.unban', ['unbanned_at' => '2026-03-01T12:00:00+00:00']],
    ]);

    it('returns 409 when a server reuses the version of a web mutation', function () {
        $serverToken = ServerToken::factory()->create();
        $banned = MinecraftPlayer::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);
        app(PlayerBanService::class)->store(new CreatePlayerBan(
            bannedUuid: new MinecraftUUID($banned->uuid),
            bannedAlias: $banned->alias,
            bannerUuid: null,
            bannerAlias: null,
            reason: 'Admin ban',
        ));
        $adminVersion = banState($serverToken, $banned->uuid)->state_version;

        $this->postBanState($serverToken, 'ban.unban', [
            'banned_uuid' => $banned->uuid,
            'banned_alias' => $banned->alias,
            'unbanned_at' => now()->toIso8601String(),
            'state_version' => $adminVersion,
        ])->assertConflict();

        expect(GamePlayerBan::whereBannedPlayer($banned)->active()->exists())->toBeTrue();
    });

    it('returns 409 without advancing the state version when the player is already banned', function () {
        $serverToken = ServerToken::factory()->create();
        $player = MinecraftPlayer::factory()->create();
        GamePlayerBan::factory()->bannedPlayer($player)->create();

        $this->postBanState($serverToken, 'ban.create', [
            'banned_uuid' => $player->uuid,
            'banned_alias' => $player->alias,
            'reason' => 'Second ban',
            'state_version' => 5,
        ])
            ->assertConflict()
            ->assertJsonPath('id', 'already_banned');

        expect(banState($serverToken, $player->uuid))->toBeNull();
        $this->assertDatabaseCount(GamePlayerBan::tableName(), 1);
    });

    it('keeps state versions separate for each server', function () {
        $firstServerToken = ServerToken::factory()->create();
        $secondServerToken = ServerToken::factory()->create();
        $banned = MinecraftPlayer::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);
        $this->postBanState($firstServerToken, 'ban.unban', [
            'banned_uuid' => $banned->uuid,
            'banned_alias' => $banned->alias,
            'unbanned_at' => now()->toIso8601String(),
            'state_version' => 50,
        ])->assertJsonPath('status', 'applied');

        $this->postBanState($secondServerToken, 'ban.create', [
            'banned_uuid' => $banned->uuid,
            'banned_alias' => $banned->alias,
            'reason' => 'Banned on second server',
            'state_version' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('status', 'applied');

        $this->assertDatabaseHas(GamePlayerBan::tableName(), ['reason' => 'Banned on second server']);
        expect(banState($firstServerToken, $banned->uuid)->state_version)->toBe(50)
            ->and(banState($secondServerToken, $banned->uuid)->state_version)->toBe(1);
    });

    it('matches state across hyphenated, trimmed and upper-case forms of a UUID', function () {
        $serverToken = ServerToken::factory()->create();
        $uuid = MinecraftUUID::random();
        Event::fake([MinecraftUuidBanned::class]);
        $this->postBanState($serverToken, 'ban.unban', [
            'banned_uuid' => strtoupper($uuid->full()),
            'banned_alias' => 'Griefer',
            'unbanned_at' => now()->toIso8601String(),
            'state_version' => 2,
        ])->assertJsonPath('status', 'applied');

        $this->postBanState($serverToken, 'ban.create', [
            'banned_uuid' => $uuid->trimmed(),
            'banned_alias' => 'Griefer',
            'reason' => 'Delayed',
            'state_version' => 1,
        ])->assertJsonPath('status', 'stale');

        $this->assertDatabaseCount('minecraft_server_ban_states', 1);
        $this->assertDatabaseCount(GamePlayerBan::tableName(), 0);
    });
});

describe('web mutations', function () {
    it('keeps a web unban when an older pending server ban arrives', function () {
        $serverToken = ServerToken::factory()->create();
        $banned = MinecraftPlayer::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);
        $banPayload = [
            'banned_uuid' => $banned->uuid,
            'banned_alias' => $banned->alias,
            'reason' => 'Pending ban',
            'created_at' => now()->toIso8601String(),
            'state_version' => 1,
        ];
        $this->postBanState($serverToken, 'ban.create', $banPayload)->assertJsonPath('status', 'applied');
        $ban = GamePlayerBan::query()->sole();
        app(PlayerBanService::class)->update(new UpdatePlayerBan(
            id: $ban->id,
            bannedUuid: new MinecraftUUID($banned->uuid),
            bannedAlias: $banned->alias,
            bannerUuid: null,
            bannerAlias: null,
            reason: $ban->reason,
            additionalInfo: $ban->additional_info,
            expiresAt: $ban->expires_at,
            createdAt: $ban->created_at,
            unbannedAt: now(),
            unbannerUuid: null,
            unbannerAlias: null,
            unbanType: UnbanType::MANUAL,
        ));

        $this->postBanState($serverToken, 'ban.create', $banPayload)
            ->assertOk()
            ->assertJsonPath('status', 'stale')
            ->assertJsonPath('is_banned', false);

        expect($ban->refresh()->unbanned_at)->not->toBeNull();
        expect((bool) banState($serverToken, $banned->uuid)->is_banned)->toBeFalse();
    });

    it('keeps a web ban when an older server unban arrives', function () {
        $serverToken = ServerToken::factory()->create();
        $banned = MinecraftPlayer::factory()->create();
        Event::fake([MinecraftUuidBanned::class]);
        app(PlayerBanService::class)->store(new CreatePlayerBan(
            bannedUuid: new MinecraftUUID($banned->uuid),
            bannedAlias: $banned->alias,
            bannerUuid: null,
            bannerAlias: null,
            reason: 'Admin ban',
        ));
        $adminVersion = banState($serverToken, $banned->uuid)->state_version;

        $this->postBanState($serverToken, 'ban.unban', [
            'banned_uuid' => $banned->uuid,
            'banned_alias' => $banned->alias,
            'unbanned_at' => now()->toIso8601String(),
            'state_version' => 1,
        ])
            ->assertOk()
            ->assertExactJson(['status' => 'stale', 'state_version' => $adminVersion, 'is_banned' => true]);

        expect(GamePlayerBan::whereBannedPlayer($banned)->active()->exists())->toBeTrue();
    });
});
