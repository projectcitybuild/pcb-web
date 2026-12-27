<?php

use App\Domains\MinecraftPlayers\Events\MinecraftPlayerUpdated;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Facades\Event;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('detaches a game account from the account it belongs to', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create();
    $player = MinecraftPlayer::factory()->for($account)->create();

    $this->actingAs($manager)
        ->from(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYER_DESTROY, [$account, $player]))
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account));

    $this->assertModelExists($player);
    expect($player->fresh()->account_id)->toBeNull();
});

it('rejects detaching a game account that belongs to a different account', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create();
    $owner = Account::factory()->create();
    $player = MinecraftPlayer::factory()->for($owner)->create();

    $this->actingAs($manager)
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYER_DESTROY, [$account, $player]))
        ->assertUnprocessable();

    expect($player->fresh()->account_id)->toBe($owner->id);
});

it('rejects detaching a game account that has no account', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create();
    $player = MinecraftPlayer::factory()->create(['account_id' => null]);

    $this->actingAs($manager)
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYER_DESTROY, [$account, $player]))
        ->assertUnprocessable();

    expect($player->fresh()->account_id)->toBeNull();
});

it('forbids detaching a game account without the account edit permission', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $account = Account::factory()->create();
    $player = MinecraftPlayer::factory()->for($account)->create();

    $this->actingAs($viewer)
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYER_DESTROY, [$account, $player]))
        ->assertForbidden();

    expect($player->fresh()->account_id)->toBe($account->id);
});

it('forbids a non-admin from detaching a game account from a staff member', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $administrator = $this->adminAccount();
    $player = MinecraftPlayer::factory()->for($administrator)->create();

    $this->actingAs($manager)
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYER_DESTROY, [$administrator, $player]))
        ->assertForbidden();

    expect($player->fresh()->account_id)->toBe($administrator->id);
});

it('tells the Minecraft servers when a game account is detached', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create();
    $player = MinecraftPlayer::factory()->for($account)->create();
    Event::fake([MinecraftPlayerUpdated::class]);

    $this->actingAs($manager)
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYER_DESTROY, [$account, $player]));

    Event::assertDispatched(MinecraftPlayerUpdated::class, fn (MinecraftPlayerUpdated $event): bool => $event->player->is($player));
});
