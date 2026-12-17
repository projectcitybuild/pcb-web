<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('revokes permissions on the next request when a role loses a permission', function () {
    config(['inertia.ssr.enabled' => false]);

    $actor = $this->adminAccount();
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);
    $role = $staff->roles()->firstOrFail();

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_ROLES_INDEX))
        ->assertOk();

    $this->actingAs($actor)
        ->put(route(RoutesWebAdmin::MANAGE_ROLES_PERMISSIONS_UPDATE, $role), [
            'role_permission_ids' => [],
        ])
        ->assertRedirect();

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_ROLES_INDEX))
        ->assertForbidden();
});
