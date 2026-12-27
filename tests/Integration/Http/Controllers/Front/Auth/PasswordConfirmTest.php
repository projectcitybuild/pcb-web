<?php

use App\Http\Routes\RoutesWebFront;
use App\Models\Account;

it('shows the confirmation form to a signed-in account', function () {
    $this->actingAs(Account::factory()->create())
        ->get(route(RoutesWebFront::FRONT_PASSWORD_CONFIRM))
        ->assertOk();
});

it('redirects a guest to login', function () {
    $this->get(route(RoutesWebFront::FRONT_PASSWORD_CONFIRM))
        ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);

    $this->post(route(RoutesWebFront::FRONT_PASSWORD_CONFIRM_SUBMIT), ['password' => 'anything'])
        ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);
});

it('sends an account to the confirmation form before a sensitive page', function () {
    $account = Account::factory()->hasFinishedTotp()->create();

    $this->actingAs($account)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_DISABLE))
        ->assertRedirectToRoute(RoutesWebFront::FRONT_PASSWORD_CONFIRM);
});

it('returns to the sensitive page after the correct password is confirmed', function () {
    $this->travelTo('2026-01-01 12:00:00');
    $account = Account::factory()->passwordHashed('secret')->hasFinishedTotp()->create();
    $this->actingAs($account)->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_DISABLE));

    $this->post(route(RoutesWebFront::FRONT_PASSWORD_CONFIRM_SUBMIT), ['password' => 'secret'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_DISABLE))
        ->assertSessionHas('auth.password_confirmed_at', strtotime('2026-01-01 12:00:00 UTC'));

    $this->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_DISABLE))
        ->assertOk();
});

it('rejects an incorrect password without confirming', function () {
    $account = Account::factory()->passwordHashed('secret')->hasFinishedTotp()->create();

    $this->actingAs($account)
        ->from(route(RoutesWebFront::FRONT_PASSWORD_CONFIRM))
        ->post(route(RoutesWebFront::FRONT_PASSWORD_CONFIRM_SUBMIT), ['password' => 'wrong'])
        ->assertRedirectToRoute(RoutesWebFront::FRONT_PASSWORD_CONFIRM)
        ->assertSessionHasErrors(['password' => 'The provided password does not match our records.'])
        ->assertSessionMissing('auth.password_confirmed_at');

    $this->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_DISABLE))
        ->assertRedirectToRoute(RoutesWebFront::FRONT_PASSWORD_CONFIRM);
});

it('rejects a missing password without confirming', function () {
    $account = Account::factory()->passwordHashed('secret')->create();

    $this->actingAs($account)
        ->post(route(RoutesWebFront::FRONT_PASSWORD_CONFIRM_SUBMIT))
        ->assertSessionHasErrors('password')
        ->assertSessionMissing('auth.password_confirmed_at');
});

it('asks for the password again once the confirmation times out', function () {
    $this->travelTo('2026-01-01 12:00:00');
    $account = Account::factory()->hasFinishedTotp()->create();
    $this->actingAs($account)
        ->withSession(['auth.password_confirmed_at' => now()->getTimestamp()]);
    $this->travel(config('auth.password_timeout') + 1)->seconds();

    $this->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_DISABLE))
        ->assertRedirectToRoute(RoutesWebFront::FRONT_PASSWORD_CONFIRM);
});

it('limits confirmation attempts to six per minute', function () {
    $account = Account::factory()->passwordHashed('secret')->create();
    for ($attempt = 0; $attempt < 6; $attempt++) {
        $this->actingAs($account)->post(route(RoutesWebFront::FRONT_PASSWORD_CONFIRM_SUBMIT), ['password' => 'wrong']);
    }

    $this->actingAs($account)
        ->post(route(RoutesWebFront::FRONT_PASSWORD_CONFIRM_SUBMIT), ['password' => 'secret'])
        ->assertTooManyRequests()
        ->assertSessionMissing('auth.password_confirmed_at');
    // Other forms that check the password must not allow more guesses
    $this->delete(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DELETE_CONFIRM), ['password' => 'secret'])
        ->assertTooManyRequests();
});
