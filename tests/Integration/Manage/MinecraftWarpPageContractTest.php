<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\MinecraftWarp;
use Illuminate\Testing\Fluent\AssertableJson as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('renders the warp edit form with the warp', function () {
    config(['inertia.ssr.enabled' => false]);

    $manager = $this->createStaffAccountWithPermissions([
        WebManagePermission::WARPS_VIEW->value,
        WebManagePermission::WARPS_EDIT->value,
    ]);
    $warp = MinecraftWarp::factory()->create(['name' => 'contract_warp']);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_EDIT, $warp))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Warps/WarpEdit')
            ->where('warp.id', $warp->id)
            ->where('warp.name', 'contract_warp')
        );
});
