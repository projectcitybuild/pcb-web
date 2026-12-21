<?php

use App\Models\Account;
use App\Models\EmailChange;

it('finds a change request by token only while it has not expired', function () {
    $this->travelTo('2026-11-15 12:00:00');
    $account = Account::factory()->create();
    EmailChange::factory()->for($account)->create(['token' => 'expired-token', 'expires_at' => '2026-11-15 12:00:00']);
    $active = EmailChange::factory()->for($account)->create(['token' => 'active-token', 'expires_at' => '2026-11-15 12:00:01']);

    expect(EmailChange::whereToken('expired-token')->whereActive()->first())->toBeNull()
        ->and(EmailChange::whereToken('active-token')->whereActive()->first()?->is($active))->toBeTrue()
        ->and(EmailChange::whereToken('unknown-token')->whereActive()->first())->toBeNull();
});

it('belongs to the account that requested the change', function () {
    $account = Account::factory()->create();
    $emailChange = EmailChange::factory()->for($account)->create();

    expect($emailChange->account->is($account))->toBeTrue();
});

it('prunes only expired change requests', function () {
    $this->travelTo('2026-11-15 12:00:00');
    $account = Account::factory()->create();
    $expired = EmailChange::factory()->for($account)->create(['expires_at' => '2026-11-15 12:00:00']);
    $active = EmailChange::factory()->for($account)->create(['expires_at' => '2026-11-15 12:00:01']);

    $this->artisan('model:prune', ['--model' => [EmailChange::class]])->assertSuccessful();

    $this->assertModelMissing($expired);
    $this->assertModelExists($active);
});
