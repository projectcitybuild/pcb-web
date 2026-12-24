<?php

namespace App\Domains\Donations\Queries;

use App\Core\Utilities\LikePattern;
use App\Models\DonationPerk;
use Illuminate\Database\Eloquent\Builder;

final class DonationPerkListQuery
{
    /**
     * Unsorted, so the caller can apply its own order and pagination.
     *
     * @param  array{search?: string|null, status?: string|null}  $filters
     * @return Builder<DonationPerk>
     */
    public function filtered(array $filters): Builder
    {
        $query = DonationPerk::query()->with([
            'account:id,username',
            'donationTier:id,name',
        ]);

        if ($filters['search'] ?? null) {
            $search = $filters['search'];

            $query->where(function (Builder $query) use ($search): void {
                $query->where('id', $search)
                    ->orWhere('donation_id', $search)
                    ->orWhereHas('account', fn (Builder $accountQuery) => $accountQuery
                        ->where('username', 'like', LikePattern::contains($search)))
                    ->orWhereHas('donationTier', fn (Builder $tierQuery) => $tierQuery
                        ->where('name', 'like', LikePattern::contains($search)));
            });
        }

        if (($filters['status'] ?? null) === 'active') {
            $query->where('is_active', true)
                ->where(fn (Builder $query) => $query
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now()));
        } elseif (($filters['status'] ?? null) === 'inactive') {
            $query->where(fn (Builder $query) => $query
                ->where('is_active', false)
                ->orWhere('expires_at', '<=', now()));
        }

        return $query;
    }
}
