<?php

namespace App\Domains\Donations\UseCases;

use App\Models\Donation;
use Illuminate\Database\Eloquent\Collection;

final class GetRecentDonations
{
    /**
     * Gets the most recent donations. Callers must only reveal the donor of a donation whose `is_public` is true.
     *
     * @return Collection<int, Donation>
     */
    public function get(int $limit = 20): Collection
    {
        return Donation::with(['account.minecraftAccount', 'payment'])
            ->latest()
            ->limit($limit)
            ->get();
    }
}
