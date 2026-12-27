<?php

namespace Tests\Integration\Http\Controllers\Front\Account\Settings;

use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use Illuminate\Support\Facades\Hash;
use Tests\Support\AccountSettingsTestActions;

uses(AccountSettingsTestActions::class);

it('shows the password form', function () {
    $this->actingAs(Account::factory()->create())
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_PASSWORD))
        ->assertOk();
});

it('changes the password when the current password is correct', function () {
    $account = Account::factory()->passwordHashed('current_password_1')->create();

    $this->from(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_PASSWORD))
        ->submitPasswordChange($account, 'current_password_1', 'new_password_1234', 'new_password_1234')
        ->assertSessionHasNoErrors()
        ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_PASSWORD)
        ->assertSessionHas('success', 'Password successfully updated');

    expect(Hash::check('new_password_1234', $account->refresh()->password))->toBeTrue();
});

it('signs out every device except the one that changed the password', function () {
    $account = Account::factory()->passwordHashed('current_password_1')->create();
    $logIn = function () use ($account): array {
        $this->flushSession();
        auth()->forgetGuards();
        $this->post(route(RoutesWebFront::FRONT_LOGIN_SUBMIT), ['email' => $account->email, 'password' => 'current_password_1'])
            ->assertSessionHasNoErrors();

        return session()->all();
    };
    $otherDevice = $logIn();
    $logIn();

    $this->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_PASSWORD_STORE), [
        'old_password' => 'current_password_1',
        'new_password' => 'new_password_1234',
        'new_password_confirm' => 'new_password_1234',
    ])->assertSessionHasNoErrors();

    auth()->forgetGuards();
    $this->get(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE))->assertOk();

    $this->flushSession();
    auth()->forgetGuards();
    $this->withSession($otherDevice)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE))
        ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);
    $this->assertGuest();
});

it('rejects an incorrect current password', function () {
    $account = Account::factory()->passwordHashed('current_password_1')->create();
    $originalPassword = $account->password;

    $this->submitPasswordChange($account, 'wrong_password_1', 'new_password_1234', 'new_password_1234')
        ->assertSessionHasErrors(['old_password' => 'Password is incorrect']);

    expect($account->refresh()->password)->toBe($originalPassword);
});

it('rejects an invalid new password', function (string $newPassword, string $confirmation, string $field, string $message) {
    $account = Account::factory()->passwordHashed('current_password_1')->create();
    $originalPassword = $account->password;

    $this->submitPasswordChange($account, 'current_password_1', $newPassword, $confirmation)
        ->assertSessionHasErrors([$field => $message]);

    expect($account->refresh()->password)->toBe($originalPassword);
})->with([
    'empty' => ['', '', 'new_password', 'The new password field is required.'],
    'too short' => ['short', 'short', 'new_password', 'The new password must be at least 12 characters.'],
    'same as current' => ['current_password_1', 'current_password_1', 'new_password', 'The new password and old password must be different.'],
    'confirmation mismatch' => ['new_password_1234', 'different_1234', 'new_password_confirm', 'The new password confirm and new password must match.'],
]);

it('limits attempts to six per minute', function () {
    $account = Account::factory()->passwordHashed('current_password_1')->create();
    for ($attempt = 0; $attempt < 6; $attempt++) {
        $this->submitPasswordChange($account, 'wrong_password_1', 'new_password_1234', 'new_password_1234')
            ->assertSessionHasErrors('old_password');
    }

    $this->submitPasswordChange($account, 'current_password_1', 'new_password_1234', 'new_password_1234')
        ->assertTooManyRequests();

    expect(Hash::check('current_password_1', $account->refresh()->password))->toBeTrue();
});

it('requires the current password', function () {
    $account = Account::factory()->passwordHashed('current_password_1')->create();

    $this->submitPasswordChange($account, '', 'new_password_1234', 'new_password_1234')
        ->assertSessionHasErrors(['old_password' => 'The old password field is required.']);

    expect(Hash::check('current_password_1', $account->refresh()->password))->toBeTrue();
});

it('redirects a guest to login', function () {
    $this->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_PASSWORD_STORE), [
        'old_password' => 'anything',
        'new_password' => 'new_password_1234',
        'new_password_confirm' => 'new_password_1234',
    ])->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);
});
