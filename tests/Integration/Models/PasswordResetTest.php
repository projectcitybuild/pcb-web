<?php

use App\Models\Account;
use App\Models\PasswordReset;

it('finds a reset by token only while it has not expired', function () {
    $this->travelTo('2026-11-15 12:00:00');
    $account = Account::factory()->create();
    PasswordReset::factory()->create(['account_id' => $account->id, 'token' => 'expired-token', 'expires_at' => '2026-11-15 12:00:00']);
    $active = PasswordReset::factory()->create(['account_id' => $account->id, 'token' => 'active-token', 'expires_at' => '2026-11-15 12:00:01']);

    expect(PasswordReset::whereToken('expired-token')->whereActive()->first())->toBeNull()
        ->and(PasswordReset::whereToken('active-token')->whereActive()->first()?->is($active))->toBeTrue()
        ->and(PasswordReset::whereToken('unknown-token')->whereActive()->first())->toBeNull();
});

it('prunes only expired resets', function () {
    $this->travelTo('2026-11-15 12:00:00');
    $account = Account::factory()->create();
    $expired = PasswordReset::factory()->create(['account_id' => $account->id, 'expires_at' => '2026-11-15 12:00:00']);
    $active = PasswordReset::factory()->create(['account_id' => $account->id, 'expires_at' => '2026-11-15 12:00:01']);

    $this->artisan('model:prune', ['--model' => [PasswordReset::class]])->assertSuccessful();

    $this->assertModelMissing($expired);
    $this->assertModelExists($active);
});
