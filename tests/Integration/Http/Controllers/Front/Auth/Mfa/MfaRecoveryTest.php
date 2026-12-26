<?php

namespace Tests\Integration\Http\Controllers\Front\Auth\Mfa;

use App\Domains\Mfa\Notifications\MfaBackupCodeUsedNotification;
use App\Http\Middleware\MfaAuthenticated;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;

it('shows the backup code form while an MFA challenge is pending', function () {
    $this->actingAs(Account::factory()->hasFinishedTotp()->create())
        ->withSession([MfaAuthenticated::NEEDS_MFA_KEY => 'true'])
        ->get(route(RoutesWebFront::FRONT_LOGIN_MFA_RECOVER))
        ->assertOk();
});

it('sends an account without a pending challenge to its profile', function () {
    Notification::fake();
    $account = Account::factory()->hasFinishedTotp()->create();

    $this->actingAs($account)
        ->delete(route(RoutesWebFront::FRONT_LOGIN_MFA_RECOVER_SUBMIT), [
            'backup_code' => Crypt::decryptString($account->totp_backup_code),
        ])
        ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_PROFILE);

    expect($account->refresh()->is_totp_enabled)->toBeTrue();
    Notification::assertNothingSent();
});

it('removes MFA, notifies the account and signs it out when the backup code is correct', function () {
    Notification::fake();
    $account = Account::factory()->hasFinishedTotp()->create(['totp_last_used' => 123]);

    $this->actingAs($account)
        ->withSession([MfaAuthenticated::NEEDS_MFA_KEY => 'true'])
        ->delete(route(RoutesWebFront::FRONT_LOGIN_MFA_RECOVER_SUBMIT), [
            'backup_code' => Crypt::decryptString($account->totp_backup_code),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN)
        ->assertSessionHas('success', 'MFA removed. Please login again')
        ->assertSessionMissing(MfaAuthenticated::NEEDS_MFA_KEY);

    $this->assertGuest();
    $this->assertDatabaseHas(Account::tableName(), [
        'id' => $account->id,
        'totp_secret' => null,
        'totp_backup_code' => null,
        'totp_last_used' => null,
        'is_totp_enabled' => false,
    ]);
    Notification::assertSentTo($account, MfaBackupCodeUsedNotification::class);
});

it('rejects an incorrect backup code and keeps MFA enabled', function () {
    Notification::fake();
    $account = Account::factory()->hasFinishedTotp()->create();

    $this->actingAs($account)
        ->withSession([MfaAuthenticated::NEEDS_MFA_KEY => 'true'])
        ->delete(route(RoutesWebFront::FRONT_LOGIN_MFA_RECOVER_SUBMIT), [
            'backup_code' => 'not-the-backup-code',
        ])
        ->assertSessionHasErrors(['backup_code' => 'Your backup code is incorrect, please try again'])
        ->assertSessionHas(MfaAuthenticated::NEEDS_MFA_KEY);

    $this->assertAuthenticatedAs($account);
    expect($account->refresh()->is_totp_enabled)->toBeTrue();
    Notification::assertNothingSent();
});

it('rejects a backup code that is not a string', function () {
    $account = Account::factory()->hasFinishedTotp()->create();

    $this->actingAs($account)
        ->withSession([MfaAuthenticated::NEEDS_MFA_KEY => 'true'])
        ->delete(route(RoutesWebFront::FRONT_LOGIN_MFA_RECOVER_SUBMIT), [
            'backup_code' => [Crypt::decryptString($account->totp_backup_code)],
        ])
        ->assertSessionHasErrors(['backup_code' => 'The backup code must be a string.']);

    expect($account->refresh()->is_totp_enabled)->toBeTrue();
});

it('requires a backup code', function () {
    Notification::fake();
    $account = Account::factory()->hasFinishedTotp()->create();

    $this->actingAs($account)
        ->withSession([MfaAuthenticated::NEEDS_MFA_KEY => 'true'])
        ->delete(route(RoutesWebFront::FRONT_LOGIN_MFA_RECOVER_SUBMIT))
        ->assertSessionHasErrors('backup_code');

    expect($account->refresh()->is_totp_enabled)->toBeTrue();
    Notification::assertNothingSent();
});

it('limits backup code attempts to six per minute', function () {
    Notification::fake();
    $account = Account::factory()->hasFinishedTotp()->create();
    for ($attempt = 0; $attempt < 6; $attempt++) {
        $this->actingAs($account)
            ->withSession([MfaAuthenticated::NEEDS_MFA_KEY => 'true'])
            ->delete(route(RoutesWebFront::FRONT_LOGIN_MFA_RECOVER_SUBMIT), ['backup_code' => 'wrong']);
    }

    $this->actingAs($account)
        ->withSession([MfaAuthenticated::NEEDS_MFA_KEY => 'true'])
        ->delete(route(RoutesWebFront::FRONT_LOGIN_MFA_RECOVER_SUBMIT), [
            'backup_code' => Crypt::decryptString($account->totp_backup_code),
        ])
        ->assertTooManyRequests();

    expect($account->refresh()->is_totp_enabled)->toBeTrue();
});

it('redirects a guest to login', function () {
    $this->get(route(RoutesWebFront::FRONT_LOGIN_MFA_RECOVER))
        ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);
});
