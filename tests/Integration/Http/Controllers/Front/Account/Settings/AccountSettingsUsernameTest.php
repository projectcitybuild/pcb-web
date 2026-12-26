<?php

namespace Tests\Integration\Http\Controllers\Front\Account\Settings;

use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use Tests\Support\AccountSettingsTestActions;

uses(AccountSettingsTestActions::class);

it('shows the username form', function () {
    $this->actingAs(Account::factory()->create())
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_USERNAME))
        ->assertOk();
});

it('changes the username', function () {
    $account = Account::factory()->create(['username' => 'old_name']);

    $this->from(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_USERNAME))
        ->submitUsernameChange($account, 'new_name')
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Username successfully updated')
        ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_USERNAME);

    expect($account->refresh()->username)->toBe('new_name');
});

it('rejects a username already used by another account', function () {
    $account = Account::factory()->create(['username' => 'old_name']);
    Account::factory()->create(['username' => 'taken_name']);

    $this->submitUsernameChange($account, 'taken_name')
        ->assertSessionHasErrors(['username' => 'The username has already been taken.']);

    expect($account->refresh()->username)->toBe('old_name');
});

it('rejects an empty username', function () {
    $account = Account::factory()->create(['username' => 'old_name']);

    $this->submitUsernameChange($account, '')
        ->assertSessionHasErrors(['username' => 'The username field is required.']);

    expect($account->refresh()->username)->toBe('old_name');
});

it('rejects a username that breaks the forum naming rules', function () {
    $account = Account::factory()->create(['username' => 'old_name']);

    $this->submitUsernameChange($account, 'has spaces')
        ->assertSessionHasErrors(['username' => 'Username must only include numbers, letters, dashes, and underscores']);

    expect($account->refresh()->username)->toBe('old_name');
});

it('redirects a guest to login', function () {
    $this->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_USERNAME_STORE), ['username' => 'new_name'])
        ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);
});
