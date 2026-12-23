<?php

namespace App\Http\Controllers\Admin\Manage\Shop;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Domains\Shop\UseCases\RevokePurchase;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\AdminPurchaseData;
use App\Models\Payment;
use App\Models\StripeProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class PurchaseController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function index(Request $request)
    {
        $this->requires(WebManagePermission::SHOP_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'created_at' => 'created_at',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $purchases = function () use ($sortableColumns, $sortState) {
            $query = Payment::whereForShop()->with(['account:id,username', 'perkGrants']);
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');

            return $query->paginate(50);
        };
        return $this->adminList(
            $request,
            component: 'Purchases/PurchaseList',
            prop: 'purchases',
            paginate: $purchases,
            toData: fn (Payment $payment): AdminPurchaseData => AdminPurchaseData::fromModel(
                $payment,
                productName: $this->productNames()[$payment->stripe_price],
            ),
            props: $sortState,
        );
    }

    /**
     * @return Collection<string, string> Product names by Stripe price ID
     */
    private function productNames(): Collection
    {
        return once(fn (): Collection => StripeProduct::whereForShop()->pluck('name', 'price_id'));
    }

    public function revoke(Payment $payment, RevokePurchase $revokePurchase)
    {
        $this->requires(WebManagePermission::SHOP_EDIT);
        abort_unless($payment->isForShop(), 404);

        $revokePurchase->execute($payment, 'Revoked by staff');

        return back()->with(['success' => 'Purchase revoked successfully.']);
    }
}
