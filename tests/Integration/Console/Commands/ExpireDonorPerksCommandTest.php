<?php

use App\Domains\Donations\Notifications\DonationEndedNotification;
use App\Models\Account;
use App\Models\Donation;
use App\Models\DonationPerk;
use App\Models\Role;
use Illuminate\Support\Facades\Notification;

it('expires donor perks past their grace period', function () {
    Notification::fake();
    $this->travelTo('2026-05-10 12:00:00');
    Role::factory()->donor()->create();
    $account = Account::factory()->create();
    $expiredPerk = DonationPerk::factory()
        ->for($account)
        ->for(Donation::factory()->for($account))
        ->create(['expires_at' => '2026-05-09 12:00:00']);
    $currentPerk = DonationPerk::factory()
        ->for($account)
        ->for(Donation::factory()->for($account))
        ->create(['expires_at' => '2026-06-01 12:00:00']);

    $this->artisan('donor-perks:expire')->assertSuccessful();

    expect($expiredPerk->refresh()->is_active)->toBeFalse()
        ->and($currentPerk->refresh()->is_active)->toBeTrue();
    Notification::assertNotSentTo($account, DonationEndedNotification::class);
});
