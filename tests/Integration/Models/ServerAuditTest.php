<?php

use App\Models\Account;
use App\Models\Server;

beforeEach(function () {
    config(['audit.console' => true]);
});

it('audits the server attributes when created', function () {
    $server = Server::factory()->create([
        'name' => 'Test Server',
        'ip' => '192.168.1.1',
    ]);

    $audit = $server->audits()->where('event', 'created')->firstOrFail();

    expect($audit->new_values)->toMatchArray([
        'name' => 'Test Server',
        'ip' => '192.168.1.1',
    ]);
});

it('attributes a server audit to the authenticated account', function () {
    $actor = Account::factory()->create();
    $this->actingAs($actor);

    $server = Server::factory()->create();

    $audit = $server->audits()->where('event', 'created')->firstOrFail();

    expect($audit->user_id)->toBe($actor->getAuthIdentifier());
    expect($audit->user_type)->toBe($actor->getMorphClass());
});
