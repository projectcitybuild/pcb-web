<?php

use App\Models\MinecraftRegistration;

it('prunes registrations once they reach their expiry time', function () {
    $this->travelTo('2026-11-15 12:00:00');
    $expired = MinecraftRegistration::factory()->create(['expires_at' => '2026-11-15 12:00:00']);
    $pending = MinecraftRegistration::factory()->create(['expires_at' => '2026-11-15 12:00:01']);

    $this->artisan('model:prune', ['--model' => [MinecraftRegistration::class]])->assertSuccessful();

    $this->assertModelMissing($expired);
    $this->assertModelExists($pending);
});

it('is expired from its expiry time onwards', function (string $expiresAt, bool $isExpired) {
    $this->travelTo('2026-11-15 12:00:00');
    $registration = MinecraftRegistration::factory()->make(['expires_at' => $expiresAt]);

    expect($registration->isExpired())->toBe($isExpired);
})->with([
    'one second left' => ['2026-11-15 12:00:01', false],
    'exactly at expiry' => ['2026-11-15 12:00:00', true],
    'past expiry' => ['2026-11-15 11:59:59', true],
]);
