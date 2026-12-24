<?php

use Admin9\OidcServer\Contracts\AtomicStateStore;
use Admin9\OidcServer\Services\FreshnessSession;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;

it('ends the session and redirects to login', function () {
    $account = Account::factory()->create();

    $this->actingAs($account)
        ->withSession(['left_over' => 'value'])
        ->get(route(RoutesWebFront::FRONT_LOGOUT))
        ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN)
        ->assertSessionMissing('left_over');

    $this->assertGuest();
});

it('redirects a guest to login', function () {
    $this->get(route(RoutesWebFront::FRONT_LOGOUT))
        ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);

    $this->assertGuest();
});

it('ends session when the OIDC freshness state has expired', function () {
    $account = Account::factory()->create();
    $this->app->instance(AtomicStateStore::class, new class implements AtomicStateStore
    {
        public function create(string $key, string $value, int $seconds): bool
        {
            return true;
        }

        public function read(string $key): ?string
        {
            return null;
        }

        public function replace(string $key, string $expected, string $value, int $seconds): bool
        {
            return true;
        }
    });

    $this->actingAs($account)
        ->withSession([FreshnessSession::KEY => [
            'schema' => 1, 'binding' => 'binding', 'revision' => 'revision',
            'authentications' => [], 'transactions' => [],
        ]])
        ->get(route(RoutesWebFront::FRONT_LOGOUT))
        ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);

    $this->assertGuest();
});
