<?php

use App\Models\Donation;
use App\Models\Payment;

beforeEach(function () {
    config(['donations.target_funding' => 1000]);
    $this->travelTo('2026-06-15 12:00:00');
});

it('fills the bar with the share of this year\'s goal raised so far', function () {
    Donation::factory()
        ->for(Payment::factory()->state(['original_unit_amount' => 12500, 'unit_quantity' => 2]))
        ->create(['created_at' => '2026-02-01 00:00:00']);

    $this->blade('<x-donation-bar />')
        ->assertSee('style="width: 25%; min-width: 75px"', escape: false)
        ->assertSee('$250.00')
        ->assertSeeInOrder(['$0', '$250', '$500', '$750', '$1000']);
});

it('caps the bar at a full goal', function () {
    Donation::factory()
        ->for(Payment::factory()->state(['original_unit_amount' => 150000, 'unit_quantity' => 1]))
        ->create(['created_at' => '2026-02-01 00:00:00']);

    $this->blade('<x-donation-bar />')
        ->assertSee('style="width: 100%; min-width: 75px"', escape: false)
        ->assertSee('$1,500.00');
});
