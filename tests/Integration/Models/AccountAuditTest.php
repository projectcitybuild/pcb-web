<?php

use App\Models\Account;

beforeEach(function () {
    config(['audit.console' => true]);
});

it('audits only explicitly included account attributes', function () {
    $account = Account::factory()->create([
        'email' => 'audited@example.test',
        'username' => 'audited-account',
    ]);

    $audit = $account->audits()->where('event', 'created')->firstOrFail();

    expect($audit->new_values)->toMatchArray([
        'email' => 'audited@example.test',
        'username' => 'audited-account',
    ]);
    expect($audit->new_values)->not->toHaveKey('password');
    expect($audit->new_values)->not->toHaveKey('remember_token');
});
