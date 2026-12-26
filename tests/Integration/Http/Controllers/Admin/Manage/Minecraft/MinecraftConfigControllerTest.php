<?php

use App\Domains\MinecraftEventBus\Events\MinecraftConfigUpdated;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\MinecraftConfig;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('renders the latest remote config version', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::REMOTE_CONFIG_EDIT->value]);
    MinecraftConfig::factory()->create(['version' => 6, 'config' => ['messages' => ['welcome' => 'Old']]]);
    $latest = MinecraftConfig::factory()->create([
        'version' => 7,
        'config' => ['messages' => ['welcome' => 'Welcome back']],
    ]);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_MINECRAFT_CONFIG_CREATE))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('MinecraftConfig/MinecraftConfig')
            ->where('config', [
                'version' => 7,
                'config' => ['messages' => ['welcome' => 'Welcome back']],
                'created_at' => $latest->created_at->toISOString(),
                'updated_at' => $latest->updated_at->toISOString(),
            ])
        );
});

it('saves a new config version and announces it to the servers', function () {
    Event::fake([MinecraftConfigUpdated::class]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::REMOTE_CONFIG_EDIT->value]);
    $previous = MinecraftConfig::factory()->create(['version' => 7]);

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_MINECRAFT_CONFIG_STORE), [
            'config' => '{"messages":{"welcome":"Hello"}}',
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Config successfully updated');

    $latest = MinecraftConfig::byLatest()->firstOrFail();
    expect($latest->version)->toBe(8)
        ->and($latest->config)->toBe(['messages' => ['welcome' => 'Hello']]);
    $this->assertModelExists($previous);
    Event::assertDispatched(MinecraftConfigUpdated::class, fn (MinecraftConfigUpdated $event) => $event->config->is($latest));
});

it('saves the first config as version 1', function () {
    Event::fake([MinecraftConfigUpdated::class]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::REMOTE_CONFIG_EDIT->value]);

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_MINECRAFT_CONFIG_STORE), [
            'config' => '{"messages":{"welcome":"Hello"}}',
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Config successfully updated');

    expect(MinecraftConfig::query()->sole()->version)->toBe(1);
    Event::assertDispatched(MinecraftConfigUpdated::class);
});

it('rejects a config that is not valid json', function () {
    Event::fake([MinecraftConfigUpdated::class]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::REMOTE_CONFIG_EDIT->value]);
    MinecraftConfig::factory()->create(['version' => 7]);

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_MINECRAFT_CONFIG_STORE), ['config' => '{not json'])
        ->assertSessionHasErrors(['config' => 'The config must be a valid JSON string.']);

    expect(MinecraftConfig::count())->toBe(1);
    Event::assertNotDispatched(MinecraftConfigUpdated::class);
});

it('forbids viewing or changing the remote config without the remote config permission', function () {
    Event::fake([MinecraftConfigUpdated::class]);
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::SERVERS_EDIT->value]);
    MinecraftConfig::factory()->create(['version' => 7]);

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_MINECRAFT_CONFIG_CREATE))
        ->assertForbidden();

    $this->actingAs($staff)
        ->post(route(RoutesWebAdmin::MANAGE_MINECRAFT_CONFIG_STORE), ['config' => '{}'])
        ->assertForbidden();

    expect(MinecraftConfig::count())->toBe(1);
    Event::assertNotDispatched(MinecraftConfigUpdated::class);
});
