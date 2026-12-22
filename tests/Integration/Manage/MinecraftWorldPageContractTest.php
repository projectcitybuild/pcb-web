<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\MinecraftWorld;
use Illuminate\Testing\Fluent\AssertableJson as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('serializes world list and edit pages through the world DTO', function () {
    config(['inertia.ssr.enabled' => false]);

    $manager = $this->createStaffAccountWithPermissions([
        WebManagePermission::WORLDS_VIEW->value,
        WebManagePermission::WORLDS_EDIT->value,
    ]);
    $world = MinecraftWorld::factory()->create(['name' => 'contract_world']);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_EDIT, $world))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Worlds/WorldEdit')
            ->where('world.id', $world->id)
            ->where('world.name', 'contract_world')
        );

    $version = $this->actingAs($manager)
        ->withHeader('X-Inertia', 'true')
        ->get(route(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_INDEX))
        ->headers->get('X-Inertia-Version');

    $this->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Version' => $version,
        'X-Inertia-Partial-Component' => 'Worlds/WorldList',
        'X-Inertia-Partial-Data' => 'worlds',
    ])
        ->get(route(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_INDEX))
        ->assertOk()
        ->assertJsonPath('props.worlds.data.0.id', $world->id)
        ->assertJsonPath('props.worlds.data.0.name', 'contract_world')
        ->assertJsonPath('props.worlds.data.0.uuid', $world->uuid);
});
