<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\MinecraftPlayer;
use App\Models\PlayerWarning;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('lists only warnings issued to the player with both players attached', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::WARNINGS_VIEW->value]);
    $player = MinecraftPlayer::factory()->create(['alias' => 'WarnedPlayer']);
    $staffPlayer = MinecraftPlayer::factory()->create(['alias' => 'StaffPlayer']);
    $warning = PlayerWarning::factory()->warnedPlayer($player)->warnedBy($staffPlayer)->create(['reason' => 'Spamming chat']);
    PlayerWarning::factory()->warnedPlayer($staffPlayer)->warnedBy($player)->create();

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_PLAYERS_WARNINGS_INDEX, $player))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $warning->id)
        ->assertJsonPath('data.0.reason', 'Spamming chat')
        ->assertJsonPath('data.0.warned_player.alias', 'WarnedPlayer')
        ->assertJsonPath('data.0.warner_player.alias', 'StaffPlayer');
});

it('forbids listing player warnings without the warning view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_VIEW->value]);
    $player = MinecraftPlayer::factory()->create();

    $this->actingAs($staff)
        ->getJson(route(RoutesWebAdmin::MANAGE_PLAYERS_WARNINGS_INDEX, $player))
        ->assertForbidden();
});
