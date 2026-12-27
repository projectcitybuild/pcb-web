<?php

namespace Tests\Integration\Http\Controllers\Front\Account\Settings;

use App\Domains\Mfa\Notifications\MfaBackupCodeRegeneratedNotification;
use App\Domains\Mfa\Notifications\MfaDisabledNotification;
use App\Domains\Mfa\Notifications\MfaEnabledNotification;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;

/**
 * @return array{'auth.password_confirmed_at': int}
 */
function passwordJustConfirmed(): array
{
    return ['auth.password_confirmed_at' => now()->getTimestamp()];
}

function currentTotpCode(Account $account): string
{
    return (new Google2FA)->getCurrentOtp(Crypt::decryptString($account->totp_secret));
}

it('shows the security page', function () {
    $this->actingAs(Account::factory()->create())
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA))
        ->assertOk()
        ->assertSee('Security');
});

it('redirects a guest away from the security page', function () {
    $this->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA))
        ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);
});

describe('starting TOTP setup', function () {
    it('requires password confirmation', function () {
        $account = Account::factory()->create();

        $this->actingAs($account)
            ->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_START))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_PASSWORD_CONFIRM);

        expect($account->refresh()->totp_secret)->toBeNull();
    });

    it('stores an encrypted secret and backup code without enabling TOTP', function () {
        $account = Account::factory()->create();

        $this->actingAs($account)
            ->withSession(passwordJustConfirmed())
            ->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_START))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_SETUP);

        $account->refresh();
        expect(Crypt::decryptString($account->totp_secret))->toHaveLength(32)
            ->and(Crypt::decryptString($account->totp_backup_code))->toHaveLength(config('auth.totp.backup_code_length'))
            ->and($account->is_totp_enabled)->toBeFalse();
    });

    it('shows the new secret and backup code on the setup page', function () {
        $account = Account::factory()->create();

        $response = $this->actingAs($account)
            ->withSession(passwordJustConfirmed())
            ->followingRedirects()
            ->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_START))
            ->assertOk();

        $account->refresh();
        $response->assertSee(Crypt::decryptString($account->totp_backup_code))
            ->assertSee(Crypt::decryptString($account->totp_secret));
    });

    it('forbids starting setup when TOTP is already enabled', function () {
        $account = Account::factory()->hasFinishedTotp()->create();
        $originalSecret = $account->totp_secret;

        $this->actingAs($account)
            ->withSession(passwordJustConfirmed())
            ->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_START))
            ->assertForbidden();

        expect($account->refresh()->totp_secret)->toBe($originalSecret);
    });

    it('forbids viewing setup when TOTP is already enabled', function () {
        $this->actingAs(Account::factory()->hasFinishedTotp()->create())
            ->withSession(passwordJustConfirmed())
            ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_SETUP))
            ->assertForbidden();
    });
});

describe('finishing TOTP setup', function () {
    it('enables TOTP with a valid code and notifies the account', function () {
        Notification::fake();
        $this->freezeTime();
        $account = Account::factory()->hasStartedTotp()->create();

        $this->actingAs($account)
            ->withSession(passwordJustConfirmed())
            ->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_FINISH), [
                'backup_saved' => 1,
                'code' => currentTotpCode($account),
            ])
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA)
            ->assertSessionHas('success', '2FA has successfully been enabled on your account');

        $account->refresh();
        expect($account->is_totp_enabled)->toBeTrue()
            ->and($account->totp_last_used)->toBe(intdiv(now()->getTimestamp(), 30));
        Notification::assertSentTo($account, MfaEnabledNotification::class);
    });

    it('ends logins that were remembered before TOTP was enabled', function () {
        Notification::fake();
        $account = Account::factory()->passwordHashed('secret')->hasStartedTotp()->create();
        $recallerName = auth()->guard('web')->getRecallerName();
        $recaller = $this->post(route(RoutesWebFront::FRONT_LOGIN_SUBMIT), [
            'email' => $account->email,
            'password' => 'secret',
            'remember_me' => 'on',
        ])->getCookie($recallerName)->getValue();

        $this->withSession(passwordJustConfirmed())
            ->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_FINISH), [
                'backup_saved' => 1,
                'code' => currentTotpCode($account),
            ])
            ->assertSessionHasNoErrors();
        $this->flushSession();
        auth()->forgetGuards();

        $this->withCookie($recallerName, $recaller)
            ->get(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);
    });

    it('rejects an incorrect code without enabling TOTP', function () {
        Notification::fake();
        $account = Account::factory()->hasStartedTotp()->create();

        $this->actingAs($account)
            ->withSession(passwordJustConfirmed())
            ->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_FINISH), [
                'backup_saved' => 1,
                'code' => '000000',
            ])
            ->assertSessionHasErrors(['code' => 'This code isn\'t valid']);

        expect($account->refresh()->is_totp_enabled)->toBeFalse();
        Notification::assertNothingSent();
    });

    it('requires the account to confirm the backup code was saved', function () {
        Notification::fake();
        $account = Account::factory()->hasStartedTotp()->create();

        $this->actingAs($account)
            ->withSession(passwordJustConfirmed())
            ->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_FINISH), [
                'code' => currentTotpCode($account),
            ])
            ->assertSessionHasErrors('backup_saved');

        expect($account->refresh()->is_totp_enabled)->toBeFalse();
        Notification::assertNothingSent();
    });

    it('requires password confirmation', function () {
        $account = Account::factory()->hasStartedTotp()->create();

        $this->actingAs($account)
            ->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_FINISH), [
                'backup_saved' => 1,
                'code' => currentTotpCode($account),
            ])
            ->assertRedirectToRoute(RoutesWebFront::FRONT_PASSWORD_CONFIRM);

        expect($account->refresh()->is_totp_enabled)->toBeFalse();
    });

    it('forbids finishing setup when TOTP is already enabled', function () {
        $this->actingAs(Account::factory()->hasFinishedTotp()->create())
            ->withSession(passwordJustConfirmed())
            ->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_FINISH), [
                'backup_saved' => 1,
                'code' => '000000',
            ])
            ->assertForbidden();
    });
});

describe('disabling TOTP', function () {
    it('requires password confirmation to view the disable page', function () {
        $this->actingAs(Account::factory()->hasFinishedTotp()->create())
            ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_DISABLE))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_PASSWORD_CONFIRM);
    });

    it('shows the disable page after password confirmation', function () {
        $this->actingAs(Account::factory()->hasFinishedTotp()->create())
            ->withSession(passwordJustConfirmed())
            ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_DISABLE))
            ->assertOk();
    });

    it('redirects to the security page when TOTP is not enabled', function () {
        $this->actingAs(Account::factory()->hasStartedTotp()->create())
            ->withSession(passwordJustConfirmed())
            ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_DISABLE))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA);
    });

    it('clears TOTP data and notifies the account', function () {
        Notification::fake();
        $account = Account::factory()->hasFinishedTotp()->create(['totp_last_used' => 123]);

        $this->actingAs($account)
            ->withSession(passwordJustConfirmed())
            ->delete(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_DISABLE_CONFIRM))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA)
            ->assertSessionHas('success', '2FA has successfully been removed from your account');

        $this->assertDatabaseHas(Account::tableName(), [
            'id' => $account->id,
            'totp_secret' => null,
            'totp_backup_code' => null,
            'is_totp_enabled' => false,
            'totp_last_used' => null,
        ]);
        Notification::assertSentTo($account, MfaDisabledNotification::class);
    });

    it('does not disable TOTP without password confirmation', function () {
        Notification::fake();
        $account = Account::factory()->hasFinishedTotp()->create();

        $this->actingAs($account)
            ->delete(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_DISABLE_CONFIRM))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_PASSWORD_CONFIRM);

        expect($account->refresh()->is_totp_enabled)->toBeTrue();
        Notification::assertNothingSent();
    });
});

describe('regenerating the backup code', function () {
    it('requires password confirmation to view the page', function () {
        $this->actingAs(Account::factory()->hasFinishedTotp()->create())
            ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_RESET_BACKUP))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_PASSWORD_CONFIRM);
    });

    it('shows the page after password confirmation', function () {
        $this->actingAs(Account::factory()->hasFinishedTotp()->create())
            ->withSession(passwordJustConfirmed())
            ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_RESET_BACKUP))
            ->assertOk();
    });

    it('replaces the backup code, shows it once and notifies the account', function () {
        Notification::fake();
        $account = Account::factory()->hasFinishedTotp()->create();
        $originalCode = Crypt::decryptString($account->totp_backup_code);

        $response = $this->actingAs($account)
            ->withSession(passwordJustConfirmed())
            ->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_RESET_BACKUP_CONFIRM))
            ->assertOk();

        $newCode = Crypt::decryptString($account->refresh()->totp_backup_code);
        expect($newCode)->not->toBe($originalCode);
        $response->assertSee($newCode);
        Notification::assertSentTo($account, MfaBackupCodeRegeneratedNotification::class);
    });

    it('does not replace the backup code without password confirmation', function () {
        Notification::fake();
        $account = Account::factory()->hasFinishedTotp()->create();
        $originalCode = $account->totp_backup_code;

        $this->actingAs($account)
            ->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_RESET_BACKUP_CONFIRM))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_PASSWORD_CONFIRM);

        expect($account->refresh()->totp_backup_code)->toBe($originalCode);
        Notification::assertNothingSent();
    });

    it('forbids regenerating when TOTP is not enabled', function (string $method, RoutesWebFront $route) {
        Notification::fake();
        $account = Account::factory()->hasStartedTotp()->create();
        $originalCode = $account->totp_backup_code;

        $this->actingAs($account)
            ->withSession(passwordJustConfirmed())
            ->{$method}(route($route))
            ->assertForbidden();

        expect($account->refresh()->totp_backup_code)->toBe($originalCode);
        Notification::assertNothingSent();
    })->with([
        'viewing' => ['get', RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_RESET_BACKUP],
        'submitting' => ['post', RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_RESET_BACKUP_CONFIRM],
    ]);
});
