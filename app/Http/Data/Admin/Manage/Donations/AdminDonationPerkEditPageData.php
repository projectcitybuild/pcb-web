<?php

namespace App\Http\Data\Admin\Manage\Donations;

use Spatie\LaravelData\Data;

final class AdminDonationPerkEditPageData extends Data
{
    /**
     * @param  list<array{id: int, name: string}>  $tiers
     */
    public function __construct(
        public AdminDonationPerkData $perk,
        public array $tiers,
    ) {}
}
