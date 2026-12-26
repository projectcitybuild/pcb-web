<?php

use App\Models\Account;
use App\Models\Trophy;

it('belongs to an account and is removed with it', function () {
    $account = Account::factory()->create();
    $trophy = Trophy::factory()->for($account)->create();
    $otherTrophy = Trophy::factory()->create();

    expect($account->trophies->modelKeys())->toBe([$trophy->id]);

    $account->delete();

    expect(Trophy::pluck('id')->all())->toBe([$otherTrophy->id]);
});
