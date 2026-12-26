<?php

use App\Models\Account;
use App\Models\AccountActivation;

it('excludes activations that have reached their expiry time', function () {
    $this->travelTo('2026-11-15 12:00:00');
    $account = Account::factory()->unactivated()->create();
    AccountActivation::factory()->create(['account_id' => $account->id, 'expires_at' => '2026-11-15 12:00:00']);
    $active = AccountActivation::factory()->create(['account_id' => $account->id, 'expires_at' => '2026-11-15 12:00:01']);

    expect(AccountActivation::whereNotExpired()->pluck('id')->all())->toBe([$active->id]);
});

it('prunes only expired activations', function () {
    $this->travelTo('2026-11-15 12:00:00');
    $account = Account::factory()->unactivated()->create();
    $expired = AccountActivation::factory()->create(['account_id' => $account->id, 'expires_at' => '2026-11-15 12:00:00']);
    $active = AccountActivation::factory()->create(['account_id' => $account->id, 'expires_at' => '2026-11-15 12:00:01']);

    $this->artisan('model:prune', ['--model' => [AccountActivation::class]])->assertSuccessful();

    $this->assertModelMissing($expired);
    $this->assertModelExists($active);
});

it('hides the activation token when serialised', function () {
    $account = Account::factory()->unactivated()->create();
    $activation = AccountActivation::factory()->create(['account_id' => $account->id]);

    expect($activation->toArray())->not->toHaveKey('token');
});
