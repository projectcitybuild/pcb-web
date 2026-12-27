<?php

namespace App\Http\Controllers\Admin\Manage\Shop;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Domains\Shop\UseCases\RevokePurchase;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Shop\AdminPurchaseData;
use App\Models\ShopPurchase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Response;

/**
 * Manages what players bought with in-game currency.
 */
class PurchaseController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function index(Request $request): Response|LengthAwarePaginator
    {
        $this->requires(WebManagePermission::SHOP_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'created_at' => 'created_at',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $purchases = function () use ($sortableColumns, $sortState) {
            $query = ShopPurchase::with(['account:id,username', 'item']);
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'Purchases/PurchaseList',
            prop: 'purchases',
            paginate: $purchases,
            toData: fn (ShopPurchase $purchase): AdminPurchaseData => AdminPurchaseData::fromModel($purchase),
            props: $sortState,
        );
    }

    public function revoke(Request $request, ShopPurchase $purchase, RevokePurchase $revokePurchase): RedirectResponse
    {
        $this->requires(WebManagePermission::SHOP_EDIT);
        $isRefund = $request->validate(['is_refund' => ['required', 'boolean']])['is_refund'];

        $revokePurchase->execute($purchase, (bool) $isRefund, $isRefund ? 'Refunded by staff' : 'Revoked by staff');

        return back()->with(['success' => $isRefund ? 'Purchase refunded successfully.' : 'Purchase revoked successfully.']);
    }
}
