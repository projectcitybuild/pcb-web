<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerIp;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('lists the player ip addresses with the most used address first', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_VIEW_IPS->value]);
    $player = MinecraftPlayer::factory()->create();
    $rarelyUsed = MinecraftPlayerIp::factory()->for($player, 'player')->create([
        'ip' => '198.51.100.1',
        'times_connected' => 2,
        'created_at' => '2026-01-01 10:00:00',
    ]);
    $mostUsed = MinecraftPlayerIp::factory()->for($player, 'player')->create([
        'ip' => '198.51.100.2',
        'times_connected' => 40,
    ]);
    MinecraftPlayerIp::factory()->for(MinecraftPlayer::factory(), 'player')->create([
        'times_connected' => 99,
    ]);

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_PLAYERS_IPS_INDEX, $player))
        ->assertOk()
        ->assertJsonPath('total', 2)
        ->assertJsonPath('data.0.id', $mostUsed->id)
        ->assertJsonPath('data.0.ip', '198.51.100.2')
        ->assertJsonPath('data.0.times_connected', 40)
        ->assertJsonPath('data.1.id', $rarelyUsed->id)
        ->assertJsonPath('data.1.player_id', $player->id)
        ->assertJsonPath('data.1.created_at', '2026-01-01T10:00:00.000000Z');
});

it('forbids listing player ip addresses without the permission to view them', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_VIEW->value]);
    $player = MinecraftPlayer::factory()->create();

    $this->actingAs($staff)
        ->getJson(route(RoutesWebAdmin::MANAGE_PLAYERS_IPS_INDEX, $player))
        ->assertForbidden();
});
