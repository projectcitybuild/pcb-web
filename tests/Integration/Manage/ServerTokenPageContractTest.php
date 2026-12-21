<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Server;
use App\Models\ServerToken;
use Illuminate\Testing\Fluent\AssertableJson as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('serializes server token list and edit pages through the server token DTO without exposing the token', function () {
    config(['inertia.ssr.enabled' => false]);

    $manager = $this->createStaffAccountWithPermissions([
        WebManagePermission::SERVER_TOKENS_VIEW->value,
        WebManagePermission::SERVER_TOKENS_EDIT->value,
    ]);
    $token = ServerToken::factory()->create([
        'token' => 'contract-token',
        'description' => 'Contract credential',
        'allowed_ips' => '192.0.2.1',
    ]);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_INDEX))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ServerTokens/ServerTokensList')
            ->where('tokens.0.id', $token->id)
            ->where('tokens.0.allowed_ips', '192.0.2.1')
            ->where('tokens.0.server_id', $token->server_id)
            ->where('tokens.0.server_name', $token->server->name)
            ->missing('tokens.0.token')
            ->where('revealed_token', null)
        );

    $this->get(route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_EDIT, $token))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ServerTokens/ServerTokenEdit')
            ->where('token.id', $token->id)
            ->where('token.description', 'Contract credential')
            ->missing('token.token')
        );
});

it('reveals a newly created server token on the next list page only', function () {
    config(['inertia.ssr.enabled' => false]);
    $server = Server::factory()->create();

    $manager = $this->createStaffAccountWithPermissions([
        WebManagePermission::SERVER_TOKENS_VIEW->value,
        WebManagePermission::SERVER_TOKENS_EDIT->value,
    ]);

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_STORE), [
            'token' => 'freshly-created-token',
            'description' => 'New credential',
            'server_id' => $server->id,
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_INDEX));

    expect(ServerToken::where('description', 'New credential')->value('server_id'))->toBe($server->id);

    $this->get(route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_INDEX))
        ->assertInertia(fn (Assert $page) => $page
            ->where('revealed_token', 'freshly-created-token')
        );

    $this->get(route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_INDEX))
        ->assertInertia(fn (Assert $page) => $page
            ->where('revealed_token', null)
        );
});

it('requires a server when creating a server token', function () {
    $manager = $this->createStaffAccountWithPermissions([
        WebManagePermission::SERVER_TOKENS_EDIT->value,
    ]);

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_STORE), [
            'token' => 'orphan-token',
            'description' => 'No server',
        ])
        ->assertSessionHasErrors(['server_id' => 'The server id field is required.']);

    expect(ServerToken::count())->toBe(0);
});
