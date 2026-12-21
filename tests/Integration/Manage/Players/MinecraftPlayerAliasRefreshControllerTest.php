<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Facades\Http;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('replaces the player alias with the current Mojang username', function () {
    Http::fake([
        'playerdb.co/api/player/minecraft/069a79f444e94726a5befca90e38aaf5' => Http::response([
            'success' => true,
            'data' => ['player' => ['username' => 'Notch', 'id' => '069a79f444e94726a5befca90e38aaf5']],
        ]),
    ]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_EDIT->value]);
    $player = MinecraftPlayer::factory()->create([
        'uuid' => '069a79f444e94726a5befca90e38aaf5',
        'alias' => 'OutdatedAlias',
    ]);

    $this->actingAs($manager)
        ->postJson(route(RoutesWebAdmin::MANAGE_PLAYERS_ALIAS_REFRESH, $player))
        ->assertOk()
        ->assertJsonPath('id', $player->id)
        ->assertJsonPath('alias', 'Notch')
        ->assertJsonPath('votes_count', 0)
        ->assertJsonPath('account.id', $player->account_id);

    expect($player->fresh()->alias)->toBe('Notch');
});

it('keeps the alias and reports an error when Mojang does not know the uuid', function () {
    Http::fake([
        'playerdb.co/*' => Http::response(['success' => false]),
    ]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_EDIT->value]);
    $player = MinecraftPlayer::factory()->create(['alias' => 'KnownAlias']);

    $this->actingAs($manager)
        ->postJson(route(RoutesWebAdmin::MANAGE_PLAYERS_ALIAS_REFRESH, $player))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'UUID not found')
        ->assertJsonValidationErrors(['uuid' => 'UUID not found']);

    expect($player->fresh()->alias)->toBe('KnownAlias');
});

it('forbids refreshing an alias without the player edit permission', function () {
    Http::fake();
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_VIEW->value]);
    $player = MinecraftPlayer::factory()->create(['alias' => 'KnownAlias']);

    $this->actingAs($viewer)
        ->postJson(route(RoutesWebAdmin::MANAGE_PLAYERS_ALIAS_REFRESH, $player))
        ->assertForbidden();

    expect($player->fresh()->alias)->toBe('KnownAlias');
    Http::assertNothingSent();
});
