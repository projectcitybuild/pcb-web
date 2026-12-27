<?php

use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerLoadout;

beforeEach(function () {
    $this->travelTo('2026-05-10 12:00:00');
    $this->player = MinecraftPlayer::factory()->create();
    $this->url = "http://api.localhost/v3/players/{$this->player->uuid}/loadout";
});

it('requires a server token', function () {
    $this->putJson($this->url, ['cosmetic_ids' => ['trail.flame'], 'changed_at' => '2026-05-10T11:00:00.000Z'])
        ->assertUnauthorized();

    $this->assertDatabaseCount(MinecraftPlayerLoadout::class, 0);
});

it('replaces the whole loadout, which can be empty', function () {
    $this->withServerToken()
        ->putJson($this->url, ['cosmetic_ids' => ['trail.flame', 'pet.cat'], 'changed_at' => '2026-05-10T11:00:00.000Z'])
        ->assertNoContent();
    expect($this->player->loadout()->sole()->cosmetic_ids)->toBe(['trail.flame', 'pet.cat']);

    $this->withServerToken()
        ->putJson($this->url, ['cosmetic_ids' => [], 'changed_at' => '2026-05-10T11:00:01.000Z'])
        ->assertNoContent();
    expect($this->player->loadout()->sole()->cosmetic_ids)->toBe([]);
});

it('keeps the latest change when requests arrive out of order', function (string $changedAt, array $expected) {
    MinecraftPlayerLoadout::factory()->for($this->player, 'player')->create([
        'cosmetic_ids' => ['trail.flame'],
        'changed_at' => '2026-05-10 11:00:00.500',
    ]);

    $this->withServerToken()
        ->putJson($this->url, ['cosmetic_ids' => ['trail.snow'], 'changed_at' => $changedAt])
        ->assertNoContent();

    expect($this->player->loadout()->sole()->cosmetic_ids)->toBe($expected);
})->with([
    '1 ms earlier' => ['2026-05-10T11:00:00.499Z', ['trail.flame']],
    '1 ms later' => ['2026-05-10T11:00:00.501Z', ['trail.snow']],
    'later, in another time zone' => ['2026-05-10T21:00:00.501+10:00', ['trail.snow']],
]);

it('does not let a resent change replace a later one when the clock of the server is slightly ahead', function () {
    $older = ['cosmetic_ids' => ['trail.flame'], 'changed_at' => '2026-05-10T12:00:03.000Z'];
    $newer = ['cosmetic_ids' => ['trail.snow'], 'changed_at' => '2026-05-10T12:00:04.000Z'];

    foreach ([$older, $newer, $older] as $change) {
        $this->travel(1)->seconds();
        $this->withServerToken()->putJson($this->url, $change)->assertNoContent();
    }

    expect($this->player->loadout()->sole()->cosmetic_ids)->toBe(['trail.snow']);
});

it('does not let a server with a wrong clock block a later change from another server', function (string $wrongTime) {
    $this->withServerToken()
        ->putJson($this->url, ['cosmetic_ids' => ['trail.flame'], 'changed_at' => $wrongTime])
        ->assertNoContent();

    $this->travel(6)->seconds();
    $this->withServerToken()
        ->putJson($this->url, ['cosmetic_ids' => ['trail.snow'], 'changed_at' => '2026-05-10T12:00:06.000Z'])
        ->assertNoContent();

    expect($this->player->loadout()->sole()->cosmetic_ids)->toBe(['trail.snow']);
})->with([
    'minutes ahead' => '2026-05-10T12:05:00.000Z',
    'years ahead' => '2030-01-01T00:00:00.000Z',
]);

it('rejects invalid input', function (array $input, string $invalidField) {
    $this->withServerToken()
        ->putJson($this->url, ['cosmetic_ids' => ['trail.flame'], 'changed_at' => '2026-05-10T11:00:00.000Z', ...$input])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($invalidField);

    $this->assertDatabaseCount(MinecraftPlayerLoadout::class, 0);
})->with([
    'ID without a slot' => [['cosmetic_ids' => ['flame']], 'cosmetic_ids.0'],
    'the same ID twice' => [['cosmetic_ids' => ['trail.flame', 'trail.flame']], 'cosmetic_ids.0'],
    'too many IDs' => [['cosmetic_ids' => array_map(fn (int $i): string => "trail.item{$i}", range(1, 51))], 'cosmetic_ids'],
    'no IDs field' => [['cosmetic_ids' => null], 'cosmetic_ids'],
    'no time' => [['changed_at' => null], 'changed_at'],
]);

it('returns 404 for an unknown player', function () {
    $this->withServerToken()
        ->putJson('http://api.localhost/v3/players/bee2c0bb-2f5b-47ce-93f9-734b3d7fef5f/loadout', [
            'cosmetic_ids' => ['trail.flame'],
            'changed_at' => '2026-05-10T11:00:00.000Z',
        ])
        ->assertNotFound();
});
