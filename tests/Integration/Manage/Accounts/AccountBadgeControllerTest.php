<?php

use App\Domains\MinecraftEventBus\Events\MinecraftPlayerUpdated;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\Badge;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
});

it('lists every badge with the badges the account already has', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $account = Account::factory()->create();
    $assignedBadge = Badge::factory()->create(['display_name' => 'Assigned']);
    $unassignedBadge = Badge::factory()->create(['display_name' => 'Unassigned']);
    $account->badges()->attach($assignedBadge);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_BADGES_INDEX, $account))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Accounts/AccountBadgeSelect')
            ->where('account_id', $account->id)
            ->where('account_badge_ids', [$assignedBadge->id])
            ->has('badges', 2)
            ->where('badges.0.id', $assignedBadge->id)
            ->where('badges.1.id', $unassignedBadge->id)
            ->where('badges.1.display_name', 'Unassigned')
        );
});

it('forbids listing account badges without the account view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_VIEW->value]);
    $account = Account::factory()->create();

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_BADGES_INDEX, $account))
        ->assertForbidden();
});

it('replaces the account badges and notifies the server about each linked player', function () {
    Event::fake([MinecraftPlayerUpdated::class]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create();
    $removedBadge = Badge::factory()->create();
    $addedBadge = Badge::factory()->create();
    $account->badges()->attach($removedBadge);
    $firstPlayer = MinecraftPlayer::factory()->for($account)->create();
    $secondPlayer = MinecraftPlayer::factory()->for($account)->create();
    MinecraftPlayer::factory()->create();

    $this->actingAs($manager)
        ->put(route(RoutesWebAdmin::MANAGE_ACCOUNTS_BADGES_UPDATE, $account), [
            'account_badge_ids' => [$addedBadge->id],
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->assertSessionHas('success', 'Badges updated successfully.');

    expect($account->badges()->pluck('badges.id')->all())->toBe([$addedBadge->id]);
    Event::assertDispatchedTimes(MinecraftPlayerUpdated::class, 2);
    Event::assertDispatched(MinecraftPlayerUpdated::class, fn (MinecraftPlayerUpdated $event) => $event->player->is($firstPlayer));
    Event::assertDispatched(MinecraftPlayerUpdated::class, fn (MinecraftPlayerUpdated $event) => $event->player->is($secondPlayer));
});

it('rejects badge ids that do not exist without changing the account badges', function (mixed $badgeIds, string $invalidField) {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create();
    $badge = Badge::factory()->create();
    $account->badges()->attach($badge);

    $this->actingAs($manager)
        ->put(route(RoutesWebAdmin::MANAGE_ACCOUNTS_BADGES_UPDATE, $account), ['account_badge_ids' => $badgeIds])
        ->assertSessionHasErrors($invalidField);

    expect($account->badges()->pluck('badges.id')->all())->toBe([$badge->id]);
})->with([
    'unknown id' => [[999999], 'account_badge_ids.0'],
    'not a list' => ['1', 'account_badge_ids'],
]);

it('removes every badge when no badge ids are submitted', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create();
    $account->badges()->attach(Badge::factory()->create());

    $this->actingAs($manager)
        ->put(route(RoutesWebAdmin::MANAGE_ACCOUNTS_BADGES_UPDATE, $account))
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account));

    expect($account->badges()->count())->toBe(0);
});

it('forbids changing account badges without the account edit permission', function () {
    Event::fake([MinecraftPlayerUpdated::class]);
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $account = Account::factory()->create();
    $badge = Badge::factory()->create();
    MinecraftPlayer::factory()->for($account)->create();

    $this->actingAs($viewer)
        ->put(route(RoutesWebAdmin::MANAGE_ACCOUNTS_BADGES_UPDATE, $account), [
            'account_badge_ids' => [$badge->id],
        ])
        ->assertForbidden();

    expect($account->badges()->count())->toBe(0);
    Event::assertNotDispatched(MinecraftPlayerUpdated::class);
});
