<?php

use App\Domains\MinecraftEventBus\Events\MinecraftPlayerUpdated;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\Event;
use App\Models\MinecraftPlayer;
use App\Models\Trophy;
use Illuminate\Support\Facades\Event as EventFacade;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
});

it('lists only the trophies of the chosen event', function () {
    $event = Event::factory()->create(['title' => 'Build-Off']);
    $trophy = Trophy::factory()->for($event)->create();
    Trophy::factory()->create();

    $this->actingAs($this->createStaffAccountWithPermissions([WebManagePermission::TROPHIES_VIEW->value]))
        ->getJson(route(RoutesWebAdmin::MANAGE_TROPHIES_INDEX, ['event_id' => $event->id]))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $trophy->id)
        ->assertJsonPath('data.0.event_title', 'Build-Off');
});

it('opens the award form with the account and event already chosen', function () {
    $account = Account::factory()->create();
    $event = Event::factory()->create();

    $this->actingAs($this->createStaffAccountWithPermissions([WebManagePermission::TROPHIES_EDIT->value]))
        ->get(route('manage.trophies.create', ['account_id' => $account->id, 'event_id' => $event->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Trophies/TrophyCreate')
            ->where('account', ['id' => $account->id, 'username' => $account->username])
            ->where('event_id', $event->id)
            ->has('events', 1)
        );
});

it('awards a trophy for a listed event', function () {
    $account = Account::factory()->create();
    $event = Event::factory()->create();

    $this->actingAs($this->createStaffAccountWithPermissions([WebManagePermission::TROPHIES_EDIT->value]))
        ->post(route('manage.trophies.store'), [
            'account_id' => $account->id,
            'event_id' => $event->id,
            'event_name' => '',
            'placement' => 1,
            'awarded_on' => '2026-07-01',
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_TROPHIES_INDEX))
        ->assertSessionHasNoErrors();

    $trophy = $account->trophies()->sole();
    expect($trophy->event_id)->toBe($event->id)
        ->and($trophy->event_name)->toBeNull()
        ->and($trophy->placement)->toBe(1)
        ->and($trophy->awarded_on->toDateString())->toBe('2026-07-01');
});

it('changes a trophy to an event that is not listed', function () {
    $trophy = Trophy::factory()->create();

    $this->actingAs($this->createStaffAccountWithPermissions([WebManagePermission::TROPHIES_EDIT->value]));
    $this->get(route(RoutesWebAdmin::MANAGE_TROPHIES_EDIT, $trophy))->assertOk();
    $this->put(route('manage.trophies.update', $trophy), ['account_id' => $trophy->account_id, 'event_name' => 'Build-Off 2015'])
        ->assertSessionHasNoErrors();

    $trophy->refresh();
    expect($trophy->event_id)->toBeNull()
        ->and($trophy->event_name)->toBe('Build-Off 2015')
        ->and($trophy->placement)->toBeNull();
});

it('requires either a listed event or an event name', function (bool $hasEvent, ?string $eventName) {
    $this->actingAs($this->createStaffAccountWithPermissions([WebManagePermission::TROPHIES_EDIT->value]))
        ->post(route('manage.trophies.store'), [
            'account_id' => Account::factory()->create()->id,
            'event_id' => $hasEvent ? Event::factory()->create()->id : null,
            'event_name' => $eventName,
        ])
        ->assertSessionHasErrors('event_name');

    expect(Trophy::count())->toBe(0);
})->with([
    'neither' => [false, null],
    'both' => [true, 'Build-Off'],
]);

it('deletes a trophy', function () {
    $trophy = Trophy::factory()->create();

    $this->actingAs($this->createStaffAccountWithPermissions([WebManagePermission::TROPHIES_EDIT->value]))
        ->delete(route('manage.trophies.destroy', $trophy))
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_TROPHIES_INDEX));

    $this->assertModelMissing($trophy);
});

it('updates the players of both accounts in-game when a trophy moves to another account', function () {
    EventFacade::fake([MinecraftPlayerUpdated::class]);
    $trophy = Trophy::factory()->create();
    $oldPlayer = MinecraftPlayer::factory()->for($trophy->account)->create();
    $newPlayer = MinecraftPlayer::factory()->for(Account::factory())->create();
    MinecraftPlayer::factory()->for(Account::factory())->create();

    $this->actingAs($this->createStaffAccountWithPermissions([WebManagePermission::TROPHIES_EDIT->value]))
        ->put(route('manage.trophies.update', $trophy), ['account_id' => $newPlayer->account_id, 'event_id' => $trophy->event_id])
        ->assertSessionHasNoErrors();

    EventFacade::assertDispatchedTimes(MinecraftPlayerUpdated::class, 2);
    EventFacade::assertDispatched(MinecraftPlayerUpdated::class, fn (MinecraftPlayerUpdated $event) => $event->player->is($oldPlayer));
    EventFacade::assertDispatched(MinecraftPlayerUpdated::class, fn (MinecraftPlayerUpdated $event) => $event->player->is($newPlayer));
});

it('finds accounts by username or linked player name without revealing their email', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::TROPHIES_EDIT->value]);
    $byUsername = Account::factory()->create(['username' => 'a_zebra_fan']);
    $byAlias = Account::factory()->create(['username' => 'b_other']);
    MinecraftPlayer::factory()->for($byAlias)->create(['alias' => 'Zebra99']);
    Account::factory()->create(['username' => 'c_unrelated']);

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_TROPHIES_ACCOUNTS_SEARCH, ['search' => 'zebra']))
        ->assertOk()
        ->assertExactJson([
            ['id' => $byUsername->id, 'username' => 'a_zebra_fan'],
            ['id' => $byAlias->id, 'username' => 'b_other'],
        ]);
});

it('forbids changing trophies without the edit permission', function () {
    $trophy = Trophy::factory()->create();
    $this->actingAs($this->createStaffAccountWithPermissions([WebManagePermission::TROPHIES_VIEW->value]));

    $this->get(route('manage.trophies.create'))->assertForbidden();
    $this->getJson(route(RoutesWebAdmin::MANAGE_TROPHIES_ACCOUNTS_SEARCH, ['search' => 'zebra']))->assertForbidden();
    $this->get(route(RoutesWebAdmin::MANAGE_TROPHIES_EDIT, $trophy))->assertForbidden();
    $this->put(route('manage.trophies.update', $trophy), [])->assertForbidden();
    $this->delete(route('manage.trophies.destroy', $trophy))->assertForbidden();
});
