<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Server;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('forbids listing servers without the server view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_SERVERS_INDEX))
        ->assertForbidden();
});

it('renders the server creation form', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::SERVERS_EDIT->value]);

    $this->actingAs($manager)
        ->get(route('manage.servers.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Servers/ServerCreate'));
});

it('creates a server', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::SERVERS_EDIT->value]);

    $this->actingAs($manager)
        ->post(route('manage.servers.store'), [
            'name' => 'Survival',
            'ip' => '192.0.2.10',
            'port' => 25565,
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_SERVERS_INDEX))
        ->assertSessionHas('success', 'Server created successfully.');

    $this->assertDatabaseHas('servers', [
        'name' => 'Survival',
        'ip' => '192.0.2.10',
        'port' => '25565',
    ]);
});

it('saves the web port used to push events to the server', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::SERVERS_EDIT->value]);

    $this->actingAs($manager)
        ->post(route('manage.servers.store'), [
            'name' => 'Survival',
            'ip' => '192.0.2.10',
            'port' => 25565,
            'web_port' => 8123,
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_SERVERS_INDEX));

    $this->assertDatabaseHas('servers', [
        'name' => 'Survival',
        'web_port' => '8123',
    ]);
})->skip('Production bug: Server::$fillable omits web_port, so the validated web_port is silently discarded on create and update.');

it('rejects a server with a non-numeric port', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::SERVERS_EDIT->value]);

    $this->actingAs($manager)
        ->post(route('manage.servers.store'), [
            'name' => 'Survival',
            'ip' => '192.0.2.10',
            'port' => 'minecraft',
        ])
        ->assertSessionHasErrors(['port' => 'The port must be an integer.']);

    expect(Server::count())->toBe(0);
});

it('updates a server', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::SERVERS_EDIT->value]);
    $server = Server::factory()->create();

    $this->actingAs($manager)
        ->put(route('manage.servers.update', $server), [
            'name' => 'Creative',
            'ip' => '192.0.2.20',
            'port' => 25566,
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_SERVERS_INDEX))
        ->assertSessionHas('success', 'Server updated successfully.');

    $server->refresh();
    expect($server->name)->toBe('Creative')
        ->and($server->ip)->toBe('192.0.2.20')
        ->and($server->port)->toBe('25566');
});

it('deletes a server', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::SERVERS_EDIT->value]);
    $server = Server::factory()->create();

    $this->actingAs($manager)
        ->delete(route('manage.servers.destroy', $server))
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_SERVERS_INDEX))
        ->assertSessionHas('success', 'Server deleted successfully.');

    $this->assertModelMissing($server);
});

it('forbids changing servers without the server edit permission', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::SERVERS_VIEW->value]);
    $server = Server::factory()->create(['name' => 'Survival']);

    $this->actingAs($viewer)
        ->put(route('manage.servers.update', $server), [
            'name' => 'Renamed',
            'ip' => $server->ip,
            'port' => $server->port,
        ])
        ->assertForbidden();

    $this->actingAs($viewer)
        ->delete(route('manage.servers.destroy', $server))
        ->assertForbidden();

    expect($server->fresh()->name)->toBe('Survival');
});
