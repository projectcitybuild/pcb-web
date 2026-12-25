<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('lists only the homes owned by the player', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::HOMES_VIEW->value]);
    $player = MinecraftPlayer::factory()->create();
    $home = MinecraftHome::factory()->for($player, 'player')->create(['name' => 'base']);
    MinecraftHome::factory()->for(MinecraftPlayer::factory(), 'player')->create();

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_PLAYERS_HOMES_INDEX, $player))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $home->id)
        ->assertJsonPath('data.0.name', 'base')
        ->assertJsonPath('data.0.world_name', $home->world->name);
});

it('forbids listing player homes without the home view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_VIEW->value]);
    $player = MinecraftPlayer::factory()->create();

    $this->actingAs($staff)
        ->getJson(route(RoutesWebAdmin::MANAGE_PLAYERS_HOMES_INDEX, $player))
        ->assertForbidden();
});
