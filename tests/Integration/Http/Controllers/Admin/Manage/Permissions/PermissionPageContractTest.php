<?php

use App\Domains\Permissions\WebManagePermission;
use App\Domains\Permissions\WebPermissions;
use App\Http\Routes\RoutesWebAdmin;
use Illuminate\Testing\Fluent\AssertableJson as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('serializes the permission list page through the permission DTO', function () {
    config(['inertia.ssr.enabled' => false]);

    $manager = $this->createStaffAccountWithPermissions([
        WebManagePermission::PERMISSIONS_VIEW->value,
    ]);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_PERMISSIONS_INDEX))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Permissions/PermissionList')
            ->where('available_permissions', array_map(fn (string $name): array => ['name' => $name], WebPermissions::names()))
            // The navigation reads the viewer's own permissions from this shared prop
            ->where('permissions', [WebManagePermission::PERMISSIONS_VIEW->value])
        );
});
