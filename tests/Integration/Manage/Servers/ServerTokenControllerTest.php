<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Server;
use App\Models\ServerToken;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('offers every server as a token owner on the creation form', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::SERVER_TOKENS_EDIT->value]);
    $survival = Server::factory()->create(['name' => 'Survival']);
    $creative = Server::factory()->create(['name' => 'Creative']);

    $this->actingAs($manager)
        ->get(route('manage.server-tokens.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ServerTokens/ServerTokenCreate')
            ->where('servers', [
                ['id' => $creative->id, 'name' => 'Creative'],
                ['id' => $survival->id, 'name' => 'Survival'],
            ])
        );
});

it('stores allowed ips from separate lines as a comma separated list', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::SERVER_TOKENS_EDIT->value]);
    $server = Server::factory()->create();

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_STORE), [
            'token' => 'restricted-token',
            'description' => 'Restricted credential',
            'allowed_ips' => "192.0.2.1\r\n\r\n 192.0.2.2 \r\n",
            'server_id' => $server->id,
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_INDEX))
        ->assertSessionHas('success', 'Server token created successfully.');

    expect(ServerToken::where('description', 'Restricted credential')->value('allowed_ips'))->toBe('192.0.2.1,192.0.2.2');
});

it('updates a token without changing its secret', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::SERVER_TOKENS_EDIT->value]);
    $token = ServerToken::factory()->create(['token' => 'original-secret']);
    $newServer = Server::factory()->create();

    $this->actingAs($manager)
        ->put(route('manage.server-tokens.update', $token), [
            'token' => 'attempted-new-secret',
            'description' => 'Renamed credential',
            'allowed_ips' => "198.51.100.1\n198.51.100.2",
            'server_id' => $newServer->id,
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_INDEX))
        ->assertSessionHas('success', 'Server token updated successfully.');

    $token->refresh();
    expect($token->description)->toBe('Renamed credential')
        ->and($token->allowed_ips)->toBe('198.51.100.1,198.51.100.2')
        ->and($token->server_id)->toBe($newServer->id);
    expect(ServerToken::findByToken('original-secret')?->id)->toBe($token->id);
});

it('keeps a token\'s allowed ips when the update does not include them', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::SERVER_TOKENS_EDIT->value]);
    $token = ServerToken::factory()->create(['allowed_ips' => '198.51.100.1']);

    $this->actingAs($manager)
        ->put(route('manage.server-tokens.update', $token), [
            'description' => 'Renamed credential',
            'server_id' => $token->server_id,
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_INDEX));

    expect($token->refresh()->allowed_ips)->toBe('198.51.100.1');
});

it('removes the ip restriction when the allowed ips are cleared', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::SERVER_TOKENS_EDIT->value]);
    $token = ServerToken::factory()->create(['allowed_ips' => '198.51.100.1']);

    $this->actingAs($manager)
        ->put(route('manage.server-tokens.update', $token), [
            'description' => 'Renamed credential',
            'allowed_ips' => "\r\n",
            'server_id' => $token->server_id,
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_INDEX));

    expect($token->refresh()->allowed_ips)->toBeNull();
});

it('deletes a token', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::SERVER_TOKENS_EDIT->value]);
    $token = ServerToken::factory()->create();

    $this->actingAs($manager)
        ->delete(route('manage.server-tokens.destroy', $token))
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_INDEX))
        ->assertSessionHas('success', 'Server token deleted successfully.');

    $this->assertModelMissing($token);
});

it('forbids managing tokens without the token edit permission', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::SERVER_TOKENS_VIEW->value]);
    $token = ServerToken::factory()->create(['description' => 'Kept']);

    $this->actingAs($viewer)
        ->get(route('manage.server-tokens.create'))
        ->assertForbidden();

    $this->actingAs($viewer)
        ->put(route('manage.server-tokens.update', $token), [
            'description' => 'Changed',
            'allowed_ips' => null,
            'server_id' => $token->server_id,
        ])
        ->assertForbidden();

    $this->actingAs($viewer)
        ->delete(route('manage.server-tokens.destroy', $token))
        ->assertForbidden();

    $this->assertModelExists($token);
    expect($token->fresh()->description)->toBe('Kept');
});

it('forbids listing tokens without the token view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::SERVERS_VIEW->value]);

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_INDEX))
        ->assertForbidden();
});
