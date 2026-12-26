<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\BuilderRankApplication;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('lists only the builder rank applications submitted by the account', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $account = Account::factory()->create();
    $application = BuilderRankApplication::factory()->for($account)->create();
    BuilderRankApplication::factory()->create();

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_ACCOUNTS_BUILDER_RANKS_INDEX, $account))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $application->id);
});

it('forbids listing builder rank applications without the account view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_VIEW->value]);
    $account = Account::factory()->create();

    $this->actingAs($staff)
        ->getJson(route(RoutesWebAdmin::MANAGE_ACCOUNTS_BUILDER_RANKS_INDEX, $account))
        ->assertForbidden();
});
