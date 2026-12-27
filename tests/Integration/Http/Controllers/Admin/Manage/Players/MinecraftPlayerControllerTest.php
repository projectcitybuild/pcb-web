<?php

use App\Domains\MinecraftPlayers\Events\MinecraftPlayerUpdated;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

function fakePlayerDbLookup(string $trimmedUuid, ?string $username): void
{
    Http::fake([
        'playerdb.co/api/player/minecraft/'.$trimmedUuid => $username === null
            ? Http::response(['success' => false, 'code' => 'minecraft.invalid_username'])
            : Http::response([
                'success' => true,
                'data' => ['player' => ['username' => $username, 'id' => $trimmedUuid]],
            ]),
    ]);
}

it('filters the player list by alias', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_VIEW->value]);
    $matching = MinecraftPlayer::factory()->create(['alias' => 'FilterTarget']);
    MinecraftPlayer::factory()->create(['alias' => 'SomeoneElse']);

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_PLAYERS_INDEX, ['alias' => 'Target']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $matching->id);
});

it('matches LIKE wildcards in the alias filter literally', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_VIEW->value]);
    $matching = MinecraftPlayer::factory()->create(['alias' => 'Under_Score']);
    MinecraftPlayer::factory()->create(['alias' => 'UnderXScore']);

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_PLAYERS_INDEX, ['alias' => 'Under_Score']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $matching->id);
});

it('forbids listing players without the player view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_VIEW->value]);

    $this->actingAs($staff)
        ->getJson(route(RoutesWebAdmin::MANAGE_PLAYERS_INDEX))
        ->assertForbidden();
});

it('renders the player creation form', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_EDIT->value]);

    $this->actingAs($manager)
        ->get(route('manage.players.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Players/PlayerCreate'));
});

it('creates a player after confirming the uuid exists with Mojang', function () {
    fakePlayerDbLookup('069a79f444e94726a5befca90e38aaf5', 'Notch');
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_EDIT->value]);
    $account = Account::factory()->create();

    $response = $this->actingAs($manager)
        ->post(route('manage.players.store'), [
            'uuid' => '069a79f4-44e9-4726-a5be-fca90e38aaf5',
            'alias' => 'Notch',
            'account_id' => $account->id,
        ]);

    $player = MinecraftPlayer::where('uuid', '069a79f444e94726a5befca90e38aaf5')->firstOrFail();
    $response->assertRedirect(route(RoutesWebAdmin::MANAGE_PLAYERS_SHOW, $player))
        ->assertSessionHas('success', 'Player created successfully.');
    expect($player->alias)->toBe('Notch')
        ->and($player->account_id)->toBe($account->id);
});

it('rejects creating a player whose uuid is unknown to Mojang', function () {
    fakePlayerDbLookup('069a79f444e94726a5befca90e38aaf5', null);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_EDIT->value]);

    $this->actingAs($manager)
        ->post(route('manage.players.store'), [
            'uuid' => '069a79f444e94726a5befca90e38aaf5',
            'alias' => 'Ghost',
        ])
        ->assertSessionHasErrors(['uuid' => 'Could not find Minecraft account matching this UUID']);

    expect(MinecraftPlayer::count())->toBe(0);
});

it('rejects creating a player linked to an account that does not exist', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_EDIT->value]);

    $this->actingAs($manager)
        ->post(route('manage.players.store'), [
            'uuid' => '069a79f444e94726a5befca90e38aaf5',
            'alias' => 'Notch',
            'account_id' => 999999,
        ])
        ->assertSessionHasErrors(['account_id' => 'The selected account id is invalid.']);

    expect(MinecraftPlayer::count())->toBe(0);
});

it('rejects changing a player uuid to one that belongs to another player', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_EDIT->value]);
    $player = MinecraftPlayer::factory()->create(['alias' => 'Original']);
    $otherPlayer = MinecraftPlayer::factory()->create();

    $this->actingAs($manager)
        ->put(route(RoutesWebAdmin::MANAGE_PLAYERS_UPDATE, $player), [
            'uuid' => $otherPlayer->uuid,
            'alias' => 'Changed',
        ])
        ->assertSessionHasErrors(['uuid' => 'A player already exists with this UUID']);

    expect($player->fresh()->alias)->toBe('Original');
});

it('stores a dashed uuid in its trimmed form when updating a player', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_EDIT->value]);
    $player = MinecraftPlayer::factory()->create();

    $this->actingAs($manager)
        ->put(route(RoutesWebAdmin::MANAGE_PLAYERS_UPDATE, $player), [
            'uuid' => '069a79f4-44e9-4726-a5be-fca90e38aaf5',
            'alias' => 'Notch',
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_PLAYERS_SHOW, $player));

    expect($player->fresh()->uuid)->toBe('069a79f444e94726a5befca90e38aaf5');
});

it('forbids updating a player without the player edit permission', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_VIEW->value]);
    $player = MinecraftPlayer::factory()->create(['alias' => 'Original']);

    $this->actingAs($viewer)
        ->put(route(RoutesWebAdmin::MANAGE_PLAYERS_UPDATE, $player), [
            'uuid' => $player->uuid,
            'alias' => 'Changed',
        ])
        ->assertForbidden();

    expect($player->fresh()->alias)->toBe('Original');
});

it('forbids a non-admin from creating a player for the account of a staff member', function () {
    fakePlayerDbLookup('069a79f444e94726a5befca90e38aaf5', 'Notch');
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_EDIT->value]);

    $this->actingAs($manager)
        ->post(route('manage.players.store'), [
            'uuid' => '069a79f444e94726a5befca90e38aaf5',
            'alias' => 'Notch',
            'account_id' => $this->adminAccount()->id,
        ])
        ->assertForbidden();

    expect(MinecraftPlayer::count())->toBe(0);
});

it('forbids a non-admin from moving a player to or from the account of a staff member', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_EDIT->value]);
    $administrator = $this->adminAccount();
    $ownPlayer = MinecraftPlayer::factory()->for($manager)->create();
    $administratorsPlayer = MinecraftPlayer::factory()->for($administrator)->create();

    $this->actingAs($manager)
        ->put(route(RoutesWebAdmin::MANAGE_PLAYERS_UPDATE, $ownPlayer), [
            'uuid' => $ownPlayer->uuid,
            'alias' => $ownPlayer->alias,
            'account_id' => $administrator->id,
        ])
        ->assertForbidden();
    $this->put(route(RoutesWebAdmin::MANAGE_PLAYERS_UPDATE, $administratorsPlayer), [
        'uuid' => $administratorsPlayer->uuid,
        'alias' => $administratorsPlayer->alias,
        'account_id' => null,
    ])->assertForbidden();

    expect($ownPlayer->fresh()->account_id)->toBe($manager->id)
        ->and($administratorsPlayer->fresh()->account_id)->toBe($administrator->id);
});

it('lets a non-admin rename the player of a staff member but not change its uuid', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_EDIT->value]);
    $player = MinecraftPlayer::factory()->for($this->adminAccount())->create();
    $originalUuid = $player->uuid;
    $url = route(RoutesWebAdmin::MANAGE_PLAYERS_UPDATE, $player);

    $this->actingAs($manager)
        ->put($url, ['uuid' => $originalUuid, 'alias' => 'Renamed', 'account_id' => $player->account_id])
        ->assertSessionHasNoErrors()
        ->assertRedirect();
    $this->put($url, ['uuid' => '069a79f444e94726a5befca90e38aaf5', 'alias' => 'Renamed'])
        ->assertForbidden();

    expect($player->fresh())->alias->toBe('Renamed')->uuid->toBe($originalUuid);
});

it('does not send the email of the linked account to the player page', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_VIEW->value]);
    $player = MinecraftPlayer::factory()->for(Account::factory()->state(['email' => 'alice@example.com']))->create();

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_PLAYERS_SHOW, $player))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('player.account.id', $player->account_id)
            ->missing('player.account.email')
        );
});

it('tells the Minecraft servers only when an edit changes the account of a player', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PLAYERS_EDIT->value]);
    $account = Account::factory()->create();
    $player = MinecraftPlayer::factory()->for($account)->create();
    $url = route(RoutesWebAdmin::MANAGE_PLAYERS_UPDATE, $player);
    Event::fake([MinecraftPlayerUpdated::class]);

    $this->actingAs($manager)->put($url, [
        'uuid' => $player->uuid,
        'alias' => 'Renamed',
        'account_id' => (string) $account->id,
    ])->assertSessionHasNoErrors();
    $this->put($url, ['uuid' => $player->uuid, 'alias' => 'RenamedAgain'])->assertSessionHasNoErrors();

    expect($player->refresh())->alias->toBe('RenamedAgain')->account_id->toBe($account->id);
    Event::assertNotDispatched(MinecraftPlayerUpdated::class);

    $this->put($url, ['uuid' => $player->uuid, 'alias' => 'RenamedAgain', 'account_id' => null]);

    expect($player->refresh()->account_id)->toBeNull();
    Event::assertDispatchedTimes(MinecraftPlayerUpdated::class, 1);
});
