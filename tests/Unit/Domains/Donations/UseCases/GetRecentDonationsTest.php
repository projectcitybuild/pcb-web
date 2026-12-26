<?php

use App\Domains\Donations\UseCases\GetRecentDonations;
use App\Models\Donation;

it('returns the most recent donations first, up to the limit', function () {
    $oldest = Donation::factory()->create(['created_at' => '2026-01-01 00:00:00']);
    $newest = Donation::factory()->create(['created_at' => '2026-03-01 00:00:00']);
    $middle = Donation::factory()->create(['created_at' => '2026-02-01 00:00:00']);

    $donations = app(GetRecentDonations::class)->get(limit: 2);

    expect($donations->modelKeys())->toBe([$newest->id, $middle->id]);
});

it('returns up to 20 donations by default', function () {
    Donation::factory()->count(21)->create();

    $donations = app(GetRecentDonations::class)->get();

    expect($donations)->toHaveCount(20);
});
