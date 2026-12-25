<?php

namespace App\Http\Data\Admin\Manage\Donations;

use Spatie\LaravelData\Data;

final class AdminDonationPageData extends Data
{
    public function __construct(
        public AdminDonationData $donation,
    ) {}
}
