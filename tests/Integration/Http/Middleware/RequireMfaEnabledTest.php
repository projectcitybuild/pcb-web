<?php

use App\Http\Routes\RoutesWebAdmin;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\Role;

it('sends staff without MFA to the security page with a setup prompt', function () {
    $staff = Account::factory()->create();
    $staff->roles()->attach(Role::factory()->administrator()->create());

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_INDEX))
        ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA)
        ->assertSessionHas('mfa_setup_required', true)
        ->assertSessionHas('mfa_setup_required_feature', 'the staff panel');
});

it('sends staff who started but did not finish MFA setup to the security page', function () {
    $staff = Account::factory()->hasStartedTotp()->create();
    $staff->roles()->attach(Role::factory()->administrator()->create());

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_INDEX))
        ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA);
});

it('lets staff with MFA enabled into the staff panel', function () {
    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::MANAGE_INDEX))
        ->assertOk();
});

it('shows the setup prompt on the security page', function () {
    $this->actingAs(Account::factory()->create())
        ->withSession(['mfa_setup_required' => true, 'mfa_setup_required_feature' => 'the staff panel'])
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA))
        ->assertOk()
        ->assertSee('Set up 2FA to use the staff panel.');
});
