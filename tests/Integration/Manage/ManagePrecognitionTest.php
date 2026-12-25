<?php

use App\Domains\Permissions\WebManagePermission;
use App\Models\MinecraftPlayer;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

/**
 * @return array<string, array{0: string, 1: WebManagePermission, 2: string}>
 */
function precognitiveForms(): array
{
    return [
        'accounts' => ['manage.accounts.store', WebManagePermission::ACCOUNTS_EDIT, 'email'],
        'badges' => ['manage.badges.store', WebManagePermission::BADGES_EDIT, 'display_name'],
        'donations' => ['manage.donations.store', WebManagePermission::DONATIONS_EDIT, 'amount'],
        'donation perks' => ['manage.donation-perks.store', WebManagePermission::DONATIONS_EDIT, 'account_id'],
        'events' => ['manage.events.store', WebManagePermission::EVENTS_EDIT, 'title'],
        'milestones' => ['manage.milestones.store', WebManagePermission::MILESTONES_EDIT, 'threshold'],
        'trophies' => ['manage.trophies.store', WebManagePermission::TROPHIES_EDIT, 'account_id'],
        'homes' => ['manage.homes.store', WebManagePermission::HOMES_EDIT, 'name'],
        'ip bans' => ['manage.ip-bans.store', WebManagePermission::IP_BANS_EDIT, 'banner_uuid'],
        'warps' => ['manage.minecraft.warps.store', WebManagePermission::WARPS_EDIT, 'name'],
        'cosmetics' => ['manage.cosmetics.store', WebManagePermission::SHOP_EDIT, 'slot'],
        'perks' => ['manage.perks.store', WebManagePermission::SHOP_EDIT, 'name'],
        'player bans' => ['manage.player-bans.store', WebManagePermission::UUID_BANS_EDIT, 'banned_uuid'],
        'players' => ['manage.players.store', WebManagePermission::PLAYERS_EDIT, 'uuid'],
        'products' => ['manage.products.store', WebManagePermission::SHOP_EDIT, 'price_id'],
        'roles' => ['manage.roles.store', WebManagePermission::ROLES_EDIT, 'name'],
        'server tokens' => ['manage.server-tokens.store', WebManagePermission::SERVER_TOKENS_EDIT, 'token'],
        'servers' => ['manage.servers.store', WebManagePermission::SERVERS_EDIT, 'name'],
        'warnings' => ['manage.warnings.store', WebManagePermission::WARNINGS_EDIT, 'warned_uuid'],
    ];
}

it('reports validation errors for precognitive create requests', function (string $route, WebManagePermission $permission, string $field) {
    $manager = $this->createStaffAccountWithPermissions([$permission->value]);

    $this->actingAs($manager)
        ->withPrecognition()
        ->withHeader('Accept', 'application/json')
        ->post(route($route), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);
})->with(precognitiveForms());

it('forbids precognitive create requests without the edit permission', function (string $route, WebManagePermission $permission) {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_VIEW->value]);

    $this->actingAs($viewer)
        ->withPrecognition()
        ->withHeader('Accept', 'application/json')
        ->post(route($route), [])
        ->assertForbidden();
})->with(precognitiveForms());

it('rejects a duplicate player uuid during precognitive validation', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_EDIT->value]);
    $player = MinecraftPlayer::factory()->create();

    $this->actingAs($manager)
        ->withPrecognition()
        ->withHeader('Accept', 'application/json')
        ->post(route('manage.players.store'), ['uuid' => $player->uuid, 'alias' => 'Someone'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['uuid']);
});
