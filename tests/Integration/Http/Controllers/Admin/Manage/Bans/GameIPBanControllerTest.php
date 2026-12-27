<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftBans\Events\IpAddressBanned;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Http\Routes\RoutesWebFront;
use App\Models\GameIPBan;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\Fluent\AssertableJson as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('redirects a guest to the login page', function () {
    $this->get(route(RoutesWebAdmin::MANAGE_IP_BANS_INDEX))
        ->assertRedirect(route(RoutesWebFront::FRONT_LOGIN));
});

it('refuses the IP ban list without the view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([]);

    $this->actingAs($staff)
        ->getJson(route(RoutesWebAdmin::MANAGE_IP_BANS_INDEX))
        ->assertForbidden();
});

it('lists IP bans newest first as JSON', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::IP_BANS_VIEW->value]);
    $older = GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->create(['created_at' => '2026-01-01 00:00:00']);
    $newer = GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->create(['created_at' => '2026-02-01 00:00:00']);

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_IP_BANS_INDEX))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $newer->id)
        ->assertJsonPath('data.1.id', $older->id);
});

it('renders the create page for an editor and refuses it otherwise', function () {
    config(['inertia.ssr.enabled' => false]);
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::IP_BANS_VIEW->value]);
    $editor = $this->createStaffAccountWithPermissions([WebManagePermission::IP_BANS_EDIT->value]);

    $this->actingAs($viewer)->get(route(RoutesWebAdmin::MANAGE_IP_BANS_CREATE))->assertForbidden();

    $this->actingAs($editor)
        ->get(route(RoutesWebAdmin::MANAGE_IP_BANS_CREATE))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('IPBans/IPBanCreate'));
});

describe('store', function () {
    it('refuses to create an IP ban without the edit permission', function () {
        $staff = $this->createStaffAccountWithPermissions([WebManagePermission::IP_BANS_VIEW->value]);

        $this->actingAs($staff)
            ->post(route(RoutesWebAdmin::MANAGE_IP_BANS_STORE), [
                'banner_uuid' => MinecraftUUID::random()->trimmed(),
                'banner_alias' => 'Moderator',
                'ip_address' => '192.0.2.1',
                'reason' => 'Alt accounts',
                'created_at' => '2026-03-01 12:00:00',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount(GameIPBan::tableName(), 0);
    });

    it('requires the IP ban fields', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::IP_BANS_EDIT->value]);

        $this->actingAs($manager)
            ->post(route(RoutesWebAdmin::MANAGE_IP_BANS_STORE), ['banner_uuid' => 'bad-uuid', 'created_at' => 'yesterday-ish'])
            ->assertInvalid([
                'banner_uuid' => 'bad-uuid is not a valid Minecraft UUID',
                'banner_alias' => 'The banner alias field is required.',
                'ip_address' => 'The ip address field is required.',
                'reason' => 'The reason field is required.',
                'created_at' => 'The created at is not a valid date.',
            ]);

        $this->assertDatabaseCount(GameIPBan::tableName(), 0);
    });

    it('creates an IP ban for a new banner and notifies servers', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::IP_BANS_EDIT->value]);
        $bannerUuid = MinecraftUUID::random();
        Event::fake([IpAddressBanned::class]);

        $this->actingAs($manager)
            ->post(route(RoutesWebAdmin::MANAGE_IP_BANS_STORE), [
                'banner_uuid' => $bannerUuid->full(),
                'banner_alias' => 'Moderator',
                'ip_address' => '192.0.2.1',
                'reason' => 'Alt accounts',
                'created_at' => '2026-03-01 12:00:00',
            ])
            ->assertRedirect(route(RoutesWebAdmin::MANAGE_IP_BANS_INDEX))
            ->assertSessionHas('success', 'Ban created successfully');

        $banner = MinecraftPlayer::whereUuid($bannerUuid)->sole();
        $ban = GameIPBan::query()->sole();
        expect($banner->alias)->toBe('Moderator')
            ->and($ban->banner_player_id)->toBe($banner->id)
            ->and($ban->ip_address)->toBe('192.0.2.1')
            ->and($ban->reason)->toBe('Alt accounts')
            ->and($ban->created_at->toDateTimeString())->toBe('2026-03-01 12:00:00');
        Event::assertDispatched(IpAddressBanned::class, fn (IpAddressBanned $event) => $event->ban->is($ban));
    });
});

describe('edit and update', function () {
    it('refuses to update an IP ban without the edit permission', function () {
        $staff = $this->createStaffAccountWithPermissions([WebManagePermission::IP_BANS_VIEW->value]);
        $banner = MinecraftPlayer::factory()->create();
        $ban = GameIPBan::factory()->bannedBy($banner)->create(['reason' => 'Original']);

        $this->actingAs($staff)->get(route(RoutesWebAdmin::MANAGE_IP_BANS_EDIT, $ban))->assertForbidden();
        $this->put(route(RoutesWebAdmin::MANAGE_IP_BANS_UPDATE, $ban), [
            'banner_uuid' => $banner->uuid,
            'banner_alias' => $banner->alias,
            'ip_address' => '192.0.2.99',
            'reason' => 'Changed',
            'created_at' => '2026-03-01 12:00:00',
        ])->assertForbidden();

        expect($ban->refresh()->reason)->toBe('Original');
    });

    it('updates the address, reason and ban time of an IP ban', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::IP_BANS_EDIT->value]);
        $banner = MinecraftPlayer::factory()->create();
        $ban = GameIPBan::factory()->bannedBy($banner)->create(['ip_address' => '192.0.2.1']);

        $this->actingAs($manager)
            ->put(route(RoutesWebAdmin::MANAGE_IP_BANS_UPDATE, $ban), [
                'banner_uuid' => $banner->uuid,
                'banner_alias' => $banner->alias,
                'ip_address' => '192.0.2.99',
                'reason' => 'Updated reason',
                'created_at' => '2026-02-01 08:00:00',
            ])
            ->assertRedirect(route(RoutesWebAdmin::MANAGE_IP_BANS_INDEX))
            ->assertSessionHas('success', 'Ban updated successfully');

        $ban->refresh();
        expect($ban->ip_address)->toBe('192.0.2.99')
            ->and($ban->reason)->toBe('Updated reason')
            ->and($ban->created_at->toDateTimeString())->toBe('2026-02-01 08:00:00');
    });

    it('changes the banner of an IP ban', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::IP_BANS_EDIT->value]);
        $ban = GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->create();
        $newBanner = MinecraftPlayer::factory()->create();

        $this->actingAs($manager)
            ->put(route(RoutesWebAdmin::MANAGE_IP_BANS_UPDATE, $ban), [
                'banner_uuid' => $newBanner->uuid,
                'banner_alias' => $newBanner->alias,
                'ip_address' => $ban->ip_address,
                'reason' => $ban->reason,
                'created_at' => '2026-02-01 08:00:00',
            ])
            ->assertRedirect(route(RoutesWebAdmin::MANAGE_IP_BANS_INDEX));

        expect($ban->refresh()->banner_player_id)->toBe($newBanner->id);
    });
});

describe('destroy', function () {
    it('refuses to delete an IP ban without the edit permission', function () {
        $staff = $this->createStaffAccountWithPermissions([WebManagePermission::IP_BANS_VIEW->value]);
        $ban = GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->create();

        $this->actingAs($staff)->delete(route(RoutesWebAdmin::MANAGE_IP_BANS_DESTROY, $ban))->assertForbidden();

        $this->assertModelExists($ban);
    });

    it('deletes an IP ban', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::IP_BANS_EDIT->value]);
        $ban = GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->create();

        $this->actingAs($manager)
            ->delete(route(RoutesWebAdmin::MANAGE_IP_BANS_DESTROY, $ban))
            ->assertRedirect(route(RoutesWebAdmin::MANAGE_IP_BANS_INDEX))
            ->assertSessionHas('success', 'Ban deleted successfully');

        $this->assertModelMissing($ban);
    });
});

it('refuses to create or change a ban when its IP address already has an active ban', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::IP_BANS_EDIT->value]);
    GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->create(['ip_address' => '192.0.2.1']);
    $otherBan = GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->create(['ip_address' => '192.0.2.2']);
    $input = [
        'banner_uuid' => MinecraftUUID::random()->full(),
        'banner_alias' => 'Moderator',
        'ip_address' => '192.0.2.1',
        'reason' => 'Alt accounts',
        'created_at' => '2026-03-01 12:00:00',
    ];
    Event::fake([IpAddressBanned::class]);

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_IP_BANS_STORE), $input)
        ->assertInvalid(['ip_address' => 'IP address already banned (192.0.2.1)']);
    $this->put(route(RoutesWebAdmin::MANAGE_IP_BANS_UPDATE, $otherBan), $input)
        ->assertInvalid(['ip_address' => 'IP address already banned (192.0.2.1)']);

    $this->assertDatabaseCount(GameIPBan::tableName(), 2);
    expect($otherBan->refresh()->ip_address)->toBe('192.0.2.2');
    Event::assertNotDispatched(IpAddressBanned::class);
});
