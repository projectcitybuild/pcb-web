<?php

use App\Domains\Mfa\Notifications\MfaDisabledNotification;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use Illuminate\Support\Facades\Notification;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('disables two factor authentication and notifies the account owner', function () {
    Notification::fake();
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->hasFinishedTotp()->create(['totp_last_used' => 56789012]);

    $this->actingAs($manager)
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_MFA_DESTROY, $account))
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->assertSessionHas('success', 'Account 2FA deactivated');

    $account->refresh();
    expect($account->is_totp_enabled)->toBeFalse()
        ->and($account->totp_secret)->toBeNull()
        ->and($account->totp_backup_code)->toBeNull()
        ->and($account->totp_last_used)->toBeNull();
    Notification::assertSentTo($account, MfaDisabledNotification::class);
});

it('forbids disabling two factor authentication without the account edit permission', function () {
    Notification::fake();
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $account = Account::factory()->hasFinishedTotp()->create();

    $this->actingAs($viewer)
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_MFA_DESTROY, $account))
        ->assertForbidden();

    expect($account->fresh()->is_totp_enabled)->toBeTrue();
    Notification::assertNothingSent();
});

it('forbids a non-admin from disabling the two factor authentication of a staff member', function (string $staffAccount) {
    Notification::fake();
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $staff = $this->{$staffAccount}();

    $this->actingAs($manager)
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_MFA_DESTROY, $staff))
        ->assertForbidden();

    expect($staff->refresh()->is_totp_enabled)->toBeTrue();
    Notification::assertNothingSent();
})->with(['administrator' => 'adminAccount', 'other staff' => 'staffAccount']);
