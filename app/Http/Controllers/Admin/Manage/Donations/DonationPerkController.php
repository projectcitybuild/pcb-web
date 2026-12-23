<?php

namespace App\Http\Controllers\Admin\Manage\Donations;

use App\Core\Utilities\LikePattern;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\AdminDonationPerkCreatePageData;
use App\Http\Data\AdminDonationPerkData;
use App\Http\Data\AdminDonationPerkEditPageData;
use App\Http\Requests\Admin\Manage\DonationPerkRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\DonationPerk;
use App\Models\DonationTier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class DonationPerkController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function index(Request $request)
    {
        $this->requires(WebManagePermission::DONATIONS_VIEW);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:191'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);
        $sortableColumns = [
            'id' => 'id',
            'account_id' => 'account_id',
            'donation_id' => 'donation_id',
            'donation_tier_id' => 'donation_tier_id',
            'is_active' => 'is_active',
            'expires_at' => 'expires_at',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $perks = function () use ($filters, $sortableColumns, $sortState) {
            $query = DonationPerk::with([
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

            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'DonationPerks/DonationPerkList',
            prop: 'perks',
            paginate: $perks,
            toData: fn (DonationPerk $perk): AdminDonationPerkData => AdminDonationPerkData::fromModel($perk),
            props: $sortState,
        );
    }

    public function create()
    {
        $this->requires(WebManagePermission::DONATIONS_EDIT);

        return $this->inertiaRender('DonationPerks/DonationPerkCreate', new AdminDonationPerkCreatePageData(
            tiers: $this->donationTiers(),
        ));
    }

    public function store(DonationPerkRequest $request)
    {
        DonationPerk::create($request->validated());

        return to_route(RoutesWebAdmin::MANAGE_DONATION_PERKS_INDEX)
            ->with(['success' => 'Donation perk created successfully.']);
    }

    public function edit(DonationPerk $donationPerk)
    {
        $this->requires(WebManagePermission::DONATIONS_EDIT);

        $donationPerk->load([
            'account:id,username',
            'donationTier:id,name',
        ]);

        return $this->inertiaRender('DonationPerks/DonationPerkEdit', new AdminDonationPerkEditPageData(
            perk: AdminDonationPerkData::fromModel($donationPerk),
            tiers: $this->donationTiers(),
        ));
    }

    public function update(DonationPerkRequest $request, DonationPerk $donationPerk)
    {
        $donationPerk->update($request->validated());

        return to_route(RoutesWebAdmin::MANAGE_DONATION_PERKS_EDIT, $donationPerk)
            ->with(['success' => 'Donation perk updated successfully.']);
    }

    public function destroy(DonationPerk $donationPerk)
    {
        $this->requires(WebManagePermission::DONATIONS_EDIT);

        $donationPerk->delete();

        return to_route(RoutesWebAdmin::MANAGE_DONATION_PERKS_INDEX)
            ->with(['success' => 'Donation perk deleted successfully.']);
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    private function donationTiers(): array
    {
        return DonationTier::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (DonationTier $tier): array => [
                'id' => $tier->id,
                'name' => $tier->name,
            ])
            ->all();
    }
}
