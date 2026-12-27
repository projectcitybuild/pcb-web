<?php

use App\Domains\MinecraftPlayers\Events\MinecraftPlayerUpdated;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('renders the player link form for the account', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create();

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYERS_CREATE, $account))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Accounts/AccountPlayerSelect')
            ->where('account_id', $account->id)
        );
});

it('forbids the player link form without the account edit permission', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $account = Account::factory()->create();

    $this->actingAs($viewer)
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYERS_CREATE, $account))
        ->assertForbidden();
});

it('creates and links a player that has never joined the server', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create();

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYERS_STORE, $account), [
            'uuid' => '069a79f4-44e9-4726-a5be-fca90e38aaf5',
            'alias' => 'Notch',
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->assertSessionHas('success', 'Player linked successfully.');

    $this->assertDatabaseHas('minecraft_players', [
        'uuid' => '069a79f444e94726a5befca90e38aaf5',
        'alias' => 'Notch',
        'account_id' => $account->id,
    ]);
});

it('links an existing player and refreshes its alias', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create();
    $player = MinecraftPlayer::factory()->create([
        'uuid' => '069a79f444e94726a5befca90e38aaf5',
        'alias' => 'OldAlias',
    ]);

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYERS_STORE, $account), [
            'uuid' => '069a79f444e94726a5befca90e38aaf5',
            'alias' => 'NewAlias',
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account));

    $player->refresh();
    expect($player->account_id)->toBe($account->id)
        ->and($player->alias)->toBe('NewAlias');
    expect(MinecraftPlayer::count())->toBe(1);
});

it('rejects linking a player with an invalid uuid or missing alias', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create();

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYERS_STORE, $account), [
            'uuid' => 'not-a-uuid',
        ])
        ->assertSessionHasErrors(['uuid', 'alias' => 'The alias field is required.']);

    expect(MinecraftPlayer::count())->toBe(0);
});

it('forbids linking a player without the account edit permission', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $account = Account::factory()->create();

    $this->actingAs($viewer)
        ->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYERS_STORE, $account), [
            'uuid' => '069a79f444e94726a5befca90e38aaf5',
            'alias' => 'Notch',
        ])
        ->assertForbidden();

    expect(MinecraftPlayer::count())->toBe(0);
});

it('forbids a non-admin from linking a player to the account of a staff member', function (string $staffAccount) {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $player = MinecraftPlayer::factory()->for($manager)->create();

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYERS_STORE, $this->{$staffAccount}()), [
            'uuid' => $player->uuid,
            'alias' => $player->alias,
        ])
        ->assertForbidden();

    expect($player->fresh()->account_id)->toBe($manager->id);
})->with(['administrator' => 'adminAccount', 'other staff' => 'staffAccount']);

it('forbids a non-admin from taking a player from the account of a staff member', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $administrator = $this->adminAccount();
    $player = MinecraftPlayer::factory()->for($administrator)->create();

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYERS_STORE, Account::factory()->create()), [
            'uuid' => $player->uuid,
            'alias' => $player->alias,
        ])
        ->assertForbidden();
    $this->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYERS_DESTROY, [$administrator, $player]))
        ->assertForbidden();

    expect($player->fresh()->account_id)->toBe($administrator->id);
});

it('lets an administrator link a player to the account of a staff member', function () {
    $staff = $this->staffAccount();
    $player = MinecraftPlayer::factory()->create(['account_id' => null]);

    $this->actingAs($this->adminAccount())
        ->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYERS_STORE, $staff), [
            'uuid' => $player->uuid,
            'alias' => $player->alias,
        ])
        ->assertSessionHasNoErrors();

    expect($player->fresh()->account_id)->toBe($staff->id);
});

it('unlinks a player from the account without deleting it', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create();
    $player = MinecraftPlayer::factory()->for($account)->create();

    $this->actingAs($manager)
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYERS_DESTROY, [$account, $player]))
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->assertSessionHas('success', 'Player unlinked successfully.');

    $this->assertModelExists($player);
    expect($player->fresh()->account_id)->toBeNull();
});

it('does not unlink a player that belongs to a different account', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create();
    $owner = Account::factory()->create();
    $player = MinecraftPlayer::factory()->for($owner)->create();

    $this->actingAs($manager)
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYERS_DESTROY, [$account, $player]))
        ->assertNotFound();

    expect($player->fresh()->account_id)->toBe($owner->id);
});

it('forbids unlinking a player without the account edit permission', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $account = Account::factory()->create();
    $player = MinecraftPlayer::factory()->for($account)->create();

    $this->actingAs($viewer)
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYERS_DESTROY, [$account, $player]))
        ->assertForbidden();

    expect($player->fresh()->account_id)->toBe($account->id);
});

it('tells the Minecraft servers when a player is linked or unlinked', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create();
    $player = MinecraftPlayer::factory()->create(['account_id' => null]);
    Event::fake([MinecraftPlayerUpdated::class]);

    $this->actingAs($manager)->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYERS_STORE, $account), [
        'uuid' => $player->uuid,
        'alias' => $player->alias,
    ]);
    Event::assertDispatchedTimes(MinecraftPlayerUpdated::class, 1);

    $this->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYERS_DESTROY, [$account, $player]));
    Event::assertDispatchedTimes(MinecraftPlayerUpdated::class, 2);
    Event::assertDispatched(MinecraftPlayerUpdated::class, fn (MinecraftPlayerUpdated $event): bool => $event->player->is($player));
});
