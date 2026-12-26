<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('lists permissions alphabetically by default', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PERMISSIONS_VIEW->value]);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_PERMISSIONS_INDEX))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Permissions/PermissionList')
            ->where('available_permissions', fn ($permissions) => collect($permissions)->pluck('name')->all() === collect($permissions)->pluck('name')->sort()->values()->all())
        );
});

it('forbids listing permissions without the permission view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_PERMISSIONS_INDEX))
        ->assertForbidden();
});
