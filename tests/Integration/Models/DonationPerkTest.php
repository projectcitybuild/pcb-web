<?php

namespace Tests\Integration\Models;

use App\Models\Account;
use App\Models\Donation;
use App\Models\DonationPerk;

beforeEach(function () {
    $this->travelTo('2026-05-10 12:00:00');
});

it('is active while active and before its expiry date', function (bool $isActiveFlag, ?string $expiresAt, bool $isActive) {
    $account = Account::factory()->create();
    $perk = DonationPerk::factory()
        ->for($account)
        ->for(Donation::factory()->for($account))
        ->create(['is_active' => $isActiveFlag, 'expires_at' => $expiresAt]);

    expect($perk->isActive())->toBe($isActive);
})->with([
    'active and expiring later' => [true, '2026-05-10 12:00:01', true],
    'active and expiring now' => [true, '2026-05-10 12:00:00', false],
    'active but expired, before the expiry job runs' => [true, '2026-05-09 12:00:00', false],
    'active and never expiring' => [true, null, true],
    'deactivated before its expiry date' => [false, '2026-06-01 00:00:00', false],
    'deactivated and never expiring' => [false, null, false],
]);
