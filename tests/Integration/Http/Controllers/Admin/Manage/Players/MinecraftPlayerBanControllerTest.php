<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('lists only bans issued against the player, including console bans', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::UUID_BANS_VIEW->value]);
    $player = MinecraftPlayer::factory()->create(['alias' => 'BannedPlayer']);
    $staffPlayer = MinecraftPlayer::factory()->create(['alias' => 'StaffPlayer']);
    $staffBan = GamePlayerBan::factory()->bannedPlayer($player)->bannedBy($staffPlayer)->create(['reason' => 'Griefing']);
    $consoleBan = GamePlayerBan::factory()->bannedPlayer($player)->bannedByConsole()->create();
    GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory())->bannedBy($player)->create();

    $response = $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_PLAYERS_BANS_INDEX, $player))
        ->assertOk()
        ->assertJsonPath('total', 2);

    $bans = collect($response->json('data'))->keyBy('id');
    expect($bans->keys()->sort()->values()->all())->toEqual(collect([$staffBan->id, $consoleBan->id])->sort()->values()->all());
    expect($bans[$staffBan->id]['reason'])->toBe('Griefing');
    expect($bans[$staffBan->id]['banned_player']['alias'])->toBe('BannedPlayer');
    expect($bans[$staffBan->id]['banner_player']['alias'])->toBe('StaffPlayer');
    expect($bans[$consoleBan->id]['banner_player'])->toBeNull();
});

it('forbids listing player bans without the ban view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_VIEW->value]);
    $player = MinecraftPlayer::factory()->create();

    $this->actingAs($staff)
        ->getJson(route(RoutesWebAdmin::MANAGE_PLAYERS_BANS_INDEX, $player))
        ->assertForbidden();
});
