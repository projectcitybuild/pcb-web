<?php

use App\Domains\Cosmetics\UseCases\SaveCosmeticDraft;
use App\Models\Cosmetic;

it('rejects requests without a server token', function () {
    $this->getJson('http://api.localhost/v3/server/cosmetics')->assertUnauthorized();
});

it('lists published and retired cosmetics in menu order, and hides drafts', function () {
    $last = Cosmetic::factory()->published('Last')->create(['sort_order' => 2002]);
    $retired = Cosmetic::factory()->published('Retired', ['item' => 'barrel'])->create(['sort_order' => 2001, 'retired_at' => now()]);
    app(SaveCosmeticDraft::class)->execute('hat.unfinished', 'Unfinished', ['item' => 'glass'], author: null);
    app(SaveCosmeticDraft::class)->execute($last->key, 'Next version', ['item' => 'glass'], author: null);

    $cosmetics = $this->withServerToken()
        ->getJson('http://api.localhost/v3/server/cosmetics')
        ->assertOk()
        ->json('cosmetics');

    expect(array_column($cosmetics, 'id'))->not->toContain('hat.unfinished')
        ->and(array_slice($cosmetics, -2))->toBe([
            ['id' => $retired->key, 'name' => 'Retired', 'schema_version' => 1, 'settings' => ['item' => 'barrel']],
            ['id' => $last->key, 'name' => 'Last', 'schema_version' => 1, 'settings' => ['item' => 'cake']],
        ]);
});
