<?php

namespace App\Http\Data\Admin\Manage\Donations;

use Spatie\LaravelData\Data;

final class AdminDonationPerkCreatePageData extends Data
{
    /**
     * @param  list<array{id: int, name: string}>  $tiers
     */
    public function __construct(
        public array $tiers,
    ) {}
}
