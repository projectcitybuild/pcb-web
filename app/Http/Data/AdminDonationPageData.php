<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminDonationPageData extends Data
{
    public function __construct(
        public AdminDonationData $donation,
    ) {}
}
