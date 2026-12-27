<?php

use App\Domains\Activation\Notifications\AccountNeedsActivationNotification;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use Illuminate\Support\Facades\Notification;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('sends a new activation email to an unactivated account', function () {
    Notification::fake();
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->unactivated()->create(['email' => 'pending@example.test']);

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_ACTIVATE_SEND, $account))
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->assertSessionHas('success', 'Activation email sent to p******@example.test');

    expect($account->activations()->count())->toBe(1);
    Notification::assertSentTo($account, AccountNeedsActivationNotification::class);
});

it('forbids resending an activation email without the account edit permission', function () {
    Notification::fake();
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $account = Account::factory()->unactivated()->create();

    $this->actingAs($viewer)
        ->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_ACTIVATE_SEND, $account))
        ->assertForbidden();

    expect($account->activations()->count())->toBe(0);
    Notification::assertNothingSent();
});

it('does not send an activation email to an account that is already activated', function () {
    Notification::fake();
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create();

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_ACTIVATE_SEND, $account))
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->assertSessionMissing('success');

    expect($account->activations()->count())->toBe(0);
    Notification::assertNothingSent();
});

it('forbids a non-admin from sending an activation email to a staff member', function () {
    Notification::fake();
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $staff = $this->staffAccount();
    $staff->forceFill(['activated' => false])->save();

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_ACTIVATE_SEND, $staff))
        ->assertForbidden();

    expect($staff->activations()->count())->toBe(0);
    Notification::assertNothingSent();
});
