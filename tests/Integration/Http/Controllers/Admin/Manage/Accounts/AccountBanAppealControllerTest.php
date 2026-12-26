<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\BanAppeal;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('lists only the ban appeals submitted by the account', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $account = Account::factory()->create();
    $appeal = BanAppeal::factory()->for($account)->create();
    BanAppeal::factory()->for(Account::factory())->create();

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_ACCOUNTS_BAN_APPEALS_INDEX, $account))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $appeal->id);
});

it('forbids listing ban appeals without the account view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_VIEW->value]);
    $account = Account::factory()->create();

    $this->actingAs($staff)
        ->getJson(route(RoutesWebAdmin::MANAGE_ACCOUNTS_BAN_APPEALS_INDEX, $account))
        ->assertForbidden();
});

it('hides the appeal email from staff who cannot view emails', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $account = Account::factory()->create();
    BanAppeal::factory()->for($account)->create(['email' => 'private-appeal@example.test']);

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_ACCOUNTS_BAN_APPEALS_INDEX, $account))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertDontSee('private-appeal@example.test');
});
