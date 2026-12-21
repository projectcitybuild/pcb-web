<?php

it('shows the days left this year, the amount left to reach the goal and this year\'s donation count', function (string $now, string $remainingDays) {
    config(['donations.target_funding' => 1000]);
    $this->travelTo($now);

    $this->blade('<x-donation-card />')
        ->assertSeeInOrder(['Days Remaining', $remainingDays, 'Amount to Reach Goal', '$1,000.00 USD', 'Number of Donations This Year', '0']);
})->with([
    'mid-year' => ['2026-06-15 12:00:00', '199'],
    'ten days before the year ends' => ['2026-12-21 12:00:00', '10'],
    'last day of the year' => ['2026-12-31 12:00:00', '0'],
]);
