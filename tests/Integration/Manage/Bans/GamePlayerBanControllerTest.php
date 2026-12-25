<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftBans\Data\UnbanType;
use App\Domains\MinecraftEventBus\Events\MinecraftUuidBanned;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\BanAppeal;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use App\Models\ServerToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\Fluent\AssertableJson as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('filters player bans by player, reason, status, and dates', function () {
    $this->travelTo('2026-03-10 12:00:00');
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::UUID_BANS_VIEW->value]);
    $targetPlayer = MinecraftPlayer::factory()
        ->for(Account::factory())
        ->create(['alias' => 'FilterTarget']);
    $otherPlayer = MinecraftPlayer::factory()
        ->for(Account::factory())
        ->create(['alias' => 'OtherPlayer']);
    $bannedByPlayer = MinecraftPlayer::factory()
        ->for(Account::factory())
        ->create(['alias' => 'StaffPlayer']);

    $activeBan = GamePlayerBan::factory()
        ->bannedPlayer($targetPlayer)
        ->bannedBy($bannedByPlayer)
        ->temporary()
        ->create([
            'reason' => 'Repeated chat spam',
            'created_at' => now()->startOfDay()->addHours(10),
            'expires_at' => now()->addDays(3)->setTime(12, 0),
        ]);
    $inactiveBan = GamePlayerBan::factory()
        ->bannedPlayer($targetPlayer)
        ->inactive()
        ->create([
            'reason' => 'Inappropriate language',
            'created_at' => now()->subDay(),
        ]);
    $otherBan = GamePlayerBan::factory()
        ->bannedPlayer($otherPlayer)
        ->temporary()
        ->create([
            'reason' => 'Another reason',
            'created_at' => now()->startOfDay()->addHours(9),
            'expires_at' => now()->addDays(6)->setTime(12, 0),
        ]);

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX, ['player' => 'FilterTarget']))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonFragment(['id' => $activeBan->id])
        ->assertJsonFragment(['id' => $inactiveBan->id]);

    $this->getJson(route(RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX, ['reason' => 'Repeated chat']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $activeBan->id);

    $this->getJson(route(RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX, [
        'banner_uuid' => (new MinecraftUUID($bannedByPlayer->uuid))->full(),
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $activeBan->id);

    $this->getJson(route(RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX, ['status' => 'active']))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonFragment(['id' => $activeBan->id])
        ->assertJsonFragment(['id' => $otherBan->id]);

    $this->getJson(route(RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX, ['status' => 'inactive']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $inactiveBan->id);

    $this->getJson(route(RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX, ['has_expiry' => '1']))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonFragment(['id' => $activeBan->id])
        ->assertJsonFragment(['id' => $otherBan->id]);

    $this->getJson(route(RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX, ['has_expiry' => '0']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $inactiveBan->id);

    $this->getJson(route(RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX, ['created_at' => now()->toDateString()]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonFragment(['id' => $activeBan->id])
        ->assertJsonFragment(['id' => $otherBan->id]);

    $this->getJson(route(RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX, ['expires_at' => now()->addDays(3)->toDateString()]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $activeBan->id);
});

it('redirects a guest to the login page', function () {
    $this->get(route(RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX))
        ->assertRedirect(route(RoutesWebFront::FRONT_LOGIN));
});

it('refuses the ban list without the view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([]);

    $this->actingAs($staff)
        ->getJson(route(RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX))
        ->assertForbidden();
});

it('renders the create page without sending the signed-in account', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::UUID_BANS_EDIT->value]);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_PLAYER_BANS->value.'.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('PlayerBans/PlayerBanCreate')
            ->missing('account')
        );
});

describe('store', function () {
    it('refuses to create a ban without the edit permission', function () {
        $staff = $this->createStaffAccountWithPermissions([WebManagePermission::UUID_BANS_VIEW->value]);

        $this->actingAs($staff)
            ->post(route(RoutesWebAdmin::MANAGE_PLAYER_BANS->value.'.store'), [
                'banned_uuid' => MinecraftUUID::random()->trimmed(),
                'banned_alias' => 'Griefer',
                'reason' => 'Griefing',
                'created_at' => '2026-03-01 12:00:00',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount(GamePlayerBan::tableName(), 0);
    });

    it('requires the ban fields', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::UUID_BANS_EDIT->value]);

        $this->actingAs($manager)
            ->post(route(RoutesWebAdmin::MANAGE_PLAYER_BANS->value.'.store'), [])
            ->assertInvalid([
                'banned_uuid' => 'The banned uuid field is required.',
                'banned_alias' => 'The banned alias field is required.',
                'reason' => 'The reason field is required.',
                'created_at' => 'The created at field is required.',
            ]);

        $this->assertDatabaseCount(GamePlayerBan::tableName(), 0);
    });

    it('rejects an invalid banner UUID and expiry date', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::UUID_BANS_EDIT->value]);

        $this->actingAs($manager)
            ->post(route(RoutesWebAdmin::MANAGE_PLAYER_BANS->value.'.store'), [
                'banned_uuid' => MinecraftUUID::random()->trimmed(),
                'banned_alias' => 'Griefer',
                'banner_uuid' => 'bad-uuid',
                'reason' => 'Griefing',
                'expires_at' => 'next week',
                'created_at' => '2026-03-01 12:00:00',
            ])
            ->assertInvalid([
                'banner_uuid' => 'bad-uuid is not a valid Minecraft UUID',
                'expires_at' => 'The expires at is not a valid date.',
            ]);
    });

    it('creates a ban, notifies servers and records it in every server ban state', function () {
        $this->travelTo('2026-03-01 12:30:00');
        $serverToken = ServerToken::factory()->create();
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::UUID_BANS_EDIT->value]);
        $bannedUuid = MinecraftUUID::random();
        $banner = MinecraftPlayer::factory()->create(['alias' => 'Moderator']);
        Event::fake([MinecraftUuidBanned::class]);

        $this->actingAs($manager)
            ->post(route(RoutesWebAdmin::MANAGE_PLAYER_BANS->value.'.store'), [
                'banned_uuid' => $bannedUuid->full(),
                'banned_alias' => 'Griefer',
                'banner_uuid' => $banner->uuid,
                'banner_alias' => 'Moderator',
                'reason' => 'Griefing spawn',
                'additional_info' => 'Destroyed the fountain',
                'expires_at' => '2026-04-01 00:00:00',
                'created_at' => '2026-03-01 12:00:00',
            ])
            ->assertRedirect(route(RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX))
            ->assertSessionHas('success', 'Ban created successfully.');

        $bannedPlayer = MinecraftPlayer::whereUuid($bannedUuid)->sole();
        $ban = GamePlayerBan::query()->sole();
        expect($bannedPlayer->alias)->toBe('Griefer')
            ->and($ban->banned_player_id)->toBe($bannedPlayer->id)
            ->and($ban->banner_player_id)->toBe($banner->id)
            ->and($ban->reason)->toBe('Griefing spawn')
            ->and($ban->additional_info)->toBe('Destroyed the fountain')
            ->and($ban->expires_at->toDateTimeString())->toBe('2026-04-01 00:00:00')
            ->and($ban->created_at->toDateTimeString())->toBe('2026-03-01 12:00:00');
        expect((bool) DB::table('minecraft_server_ban_states')
            ->where('server_id', $serverToken->server_id)
            ->where('banned_uuid', $bannedUuid->full())
            ->value('is_banned'))->toBeTrue();
        Event::assertDispatched(MinecraftUuidBanned::class, fn (MinecraftUuidBanned $event) => $event->ban->is($ban));
    });

    it('reports an existing active ban as a form error', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::UUID_BANS_EDIT->value]);
        $player = MinecraftPlayer::factory()->create();
        GamePlayerBan::factory()->bannedPlayer($player)->create();
        Event::fake([MinecraftUuidBanned::class]);

        $this->actingAs($manager)
            ->post(route(RoutesWebAdmin::MANAGE_PLAYER_BANS->value.'.store'), [
                'banned_uuid' => $player->uuid,
                'banned_alias' => $player->alias,
                'reason' => 'Second ban',
                'created_at' => '2026-03-01 12:00:00',
            ])
            ->assertSessionHasErrors('banned_uuid');

        $this->assertDatabaseCount(GamePlayerBan::tableName(), 1);
        Event::assertNotDispatched(MinecraftUuidBanned::class);
    });
});

describe('edit and update', function () {
    it('refuses the edit page without the edit permission', function () {
        $staff = $this->createStaffAccountWithPermissions([WebManagePermission::UUID_BANS_VIEW->value]);
        $ban = GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory())->create();

        $this->actingAs($staff)
            ->get(route(RoutesWebAdmin::MANAGE_PLAYER_BANS_EDIT, $ban))
            ->assertForbidden();
    });

    it('refuses to update a ban without the edit permission', function () {
        $staff = $this->createStaffAccountWithPermissions([WebManagePermission::UUID_BANS_VIEW->value]);
        $player = MinecraftPlayer::factory()->create();
        $ban = GamePlayerBan::factory()->bannedPlayer($player)->create(['reason' => 'Original']);

        $this->actingAs($staff)
            ->put(route(RoutesWebAdmin::MANAGE_PLAYER_BANS->value.'.update', $ban), [
                'banned_uuid' => $player->uuid,
                'banned_alias' => $player->alias,
                'reason' => 'Changed',
                'created_at' => '2026-03-01 12:00:00',
            ])
            ->assertForbidden();

        expect($ban->refresh()->reason)->toBe('Original');
    });

    it('rejects an unknown unban type on update', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::UUID_BANS_EDIT->value]);
        $player = MinecraftPlayer::factory()->create();
        $ban = GamePlayerBan::factory()->bannedPlayer($player)->create();

        $this->actingAs($manager)
            ->put(route(RoutesWebAdmin::MANAGE_PLAYER_BANS->value.'.update', $ban), [
                'banned_uuid' => $player->uuid,
                'banned_alias' => $player->alias,
                'reason' => 'Griefing',
                'created_at' => '2026-03-01 12:00:00',
                'unban_type' => 'forgiven',
            ])
            ->assertInvalid(['unban_type' => 'The selected unban type is invalid.']);
    });

    it('unbans a player through an update and records the unban in the server ban state', function () {
        $serverToken = ServerToken::factory()->create();
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::UUID_BANS_EDIT->value]);
        $player = MinecraftPlayer::factory()->create();
        $unbanner = MinecraftPlayer::factory()->create();
        $ban = GamePlayerBan::factory()->bannedPlayer($player)->create();
        Event::fake([MinecraftUuidBanned::class]);

        $this->actingAs($manager)
            ->put(route(RoutesWebAdmin::MANAGE_PLAYER_BANS->value.'.update', $ban), [
                'banned_uuid' => $player->uuid,
                'banned_alias' => $player->alias,
                'reason' => 'Appeal accepted',
                'created_at' => '2026-03-01 12:00:00',
                'unbanned_at' => '2026-03-02 12:00:00',
                'unbanner_uuid' => $unbanner->uuid,
                'unbanner_alias' => $unbanner->alias,
                'unban_type' => 'manual',
            ])
            ->assertRedirect(route(RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX))
            ->assertSessionHas('success', 'Ban updated successfully.');

        $ban->refresh();
        expect($ban->reason)->toBe('Appeal accepted')
            ->and($ban->unbanned_at->toDateTimeString())->toBe('2026-03-02 12:00:00')
            ->and($ban->unbanner_player_id)->toBe($unbanner->id)
            ->and($ban->unban_type)->toBe(UnbanType::MANUAL);
        expect((bool) DB::table('minecraft_server_ban_states')->where('server_id', $serverToken->server_id)->value('is_banned'))->toBeFalse();
        Event::assertNotDispatched(MinecraftUuidBanned::class);
    });

    it('notifies servers of an edited ban only while it is active', function (array $banState, int $expectedNotifications) {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::UUID_BANS_EDIT->value]);
        $player = MinecraftPlayer::factory()->create();
        $ban = GamePlayerBan::factory()->bannedPlayer($player)->create($banState);
        Event::fake([MinecraftUuidBanned::class]);

        $this->actingAs($manager)
            ->put(route(RoutesWebAdmin::MANAGE_PLAYER_BANS->value.'.update', $ban), [
                'banned_uuid' => $player->uuid,
                'banned_alias' => $player->alias,
                'reason' => 'Fixed a typo',
                'created_at' => '2026-03-01 12:00:00',
                'expires_at' => $ban->expires_at?->toDateTimeString(),
            ])
            ->assertSessionHasNoErrors();

        expect($ban->refresh()->reason)->toBe('Fixed a typo');
        Event::assertDispatchedTimes(MinecraftUuidBanned::class, $expectedNotifications);
    })->with([
        'permanent' => [['expires_at' => null], 1],
        'temporary' => [fn () => ['expires_at' => now()->addDay()], 1],
        'expired' => [fn () => ['expires_at' => now()->subDay()], 0],
    ]);
});

describe('destroy', function () {
    it('refuses to delete a ban without the edit permission', function () {
        $staff = $this->createStaffAccountWithPermissions([WebManagePermission::UUID_BANS_VIEW->value]);
        $ban = GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory())->create();

        $this->actingAs($staff)
            ->delete(route(RoutesWebAdmin::MANAGE_PLAYER_BANS->value.'.destroy', $ban))
            ->assertForbidden();

        $this->assertModelExists($ban);
    });

    it('deletes a ban and records the player as unbanned on every server', function () {
        $serverToken = ServerToken::factory()->create();
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::UUID_BANS_EDIT->value]);
        $ban = GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory())->create();

        $this->actingAs($manager)
            ->delete(route(RoutesWebAdmin::MANAGE_PLAYER_BANS->value.'.destroy', $ban))
            ->assertRedirect(route(RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX))
            ->assertSessionHas('success', 'Ban deleted successfully.');

        $this->assertModelMissing($ban);
        expect((bool) DB::table('minecraft_server_ban_states')->where('server_id', $serverToken->server_id)->sole()->is_banned)->toBeFalse();
    });

    it('keeps the appeals of a deleted ban', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::UUID_BANS_EDIT->value]);
        $ban = GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory())->create();
        $otherBan = GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory())->create();
        $appeal = BanAppeal::factory()->create(['game_ban_id' => $ban->id]);
        $otherAppeal = BanAppeal::factory()->create(['game_ban_id' => $otherBan->id]);

        $this->actingAs($manager)
            ->delete(route(RoutesWebAdmin::MANAGE_PLAYER_BANS->value.'.destroy', $ban))
            ->assertRedirect(route(RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX))
            ->assertSessionHas('success', 'Ban deleted successfully.');

        $this->assertModelMissing($ban);
        expect($appeal->refresh()->game_ban_id)->toBeNull()
            ->and($otherAppeal->refresh()->game_ban_id)->toBe($otherBan->id);
    });
});
