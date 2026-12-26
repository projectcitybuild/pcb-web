<?php

namespace App\Http\Controllers\Admin\Manage\Donations;

use App\Domains\Donations\Data\ManualDonationAmount;
use App\Domains\Donations\UseCases\GetAnnualDonationStats;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Donations\AdminDonationData;
use App\Http\Data\Admin\Manage\Donations\AdminDonationPageData;
use App\Http\Requests\Admin\Manage\DonationRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Donation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class DonationController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function index(Request $request)
    {
        $this->requires(WebManagePermission::DONATIONS_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'amount' => 'amount',
            'created_at' => 'created_at',
        ];
        $canViewEmail = $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL);
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $donations = function () use ($sortableColumns, $sortState) {
            $query = Donation::with('account', 'payment');
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'Donations/DonationList',
            prop: 'donations',
            paginate: $donations,
            toData: fn (Donation $donation): AdminDonationData => AdminDonationData::fromModel($donation, $canViewEmail),
            props: $sortState,
        );
    }

    public function show(Donation $donation)
    {
        $this->requires(WebManagePermission::DONATIONS_VIEW);

        $donation->load('account', 'payment');

        return $this->inertiaRender('Donations/DonationShow', new AdminDonationPageData(
            donation: AdminDonationData::fromModel($donation, $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL)),
        ));
    }

    public function create(Request $request)
    {
        $this->requires(WebManagePermission::DONATIONS_EDIT);

        return $this->inertiaRender('Donations/DonationCreate');
    }

    public function store(DonationRequest $request)
    {
        $validated = $request->validated();

        Donation::create([
            ...$validated,
            'amount' => ManualDonationAmount::toUsdCents((float) $validated['amount']),
        ]);

        Cache::forget(GetAnnualDonationStats::CACHE_KEY);

        return to_route(RoutesWebAdmin::MANAGE_DONATIONS_INDEX)
            ->with(['success' => 'Donation created successfully.']);
    }

    public function edit(Donation $donation)
    {
        $this->requires(WebManagePermission::DONATIONS_EDIT);

        return $this->inertiaRender('Donations/DonationEdit', new AdminDonationPageData(
            donation: AdminDonationData::fromModel($donation, $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL)),
        ));
    }

    public function update(DonationRequest $request, Donation $donation)
    {
        $validated = $request->validated();

        $donation->update([
            ...$validated,
            'amount' => ManualDonationAmount::toUsdCents((float) $validated['amount']),
        ]);

        Cache::forget(GetAnnualDonationStats::CACHE_KEY);

        return to_route(RoutesWebAdmin::MANAGE_DONATIONS_SHOW, $donation)
            ->with(['success' => 'Donation updated successfully.']);
    }

    public function destroy(Request $request, Donation $donation)
    {
        $this->requires(WebManagePermission::DONATIONS_EDIT);

        if ($donation->perks()->exists()) {
            throw ValidationException::withMessages([
                'donation' => 'This donation has perks. Delete its perks before deleting the donation.',
            ]);
        }

        $donation->delete();

        Cache::forget(GetAnnualDonationStats::CACHE_KEY);

        return to_route(RoutesWebAdmin::MANAGE_DONATIONS_INDEX)
            ->with(['success' => 'Donation deleted successfully.']);
    }
}
