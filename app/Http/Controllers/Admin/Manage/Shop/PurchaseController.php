<?php

namespace App\Http\Controllers\Admin\Manage\Shop;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Domains\Shop\UseCases\RevokePurchase;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\AdminPurchaseData;
use App\Models\Payment;
use App\Models\StripeProduct;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PurchaseController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;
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

            $productNames = StripeProduct::whereForShop()->pluck('name', 'price_id');

            return $query->paginate(50)->through(
                fn (Payment $payment): array => AdminPurchaseData::fromModel(
                    $payment,
                    productName: $productNames[$payment->stripe_price],
                )->toArray(),
            );
        };

        if ($request->wantsJson()) {
            return $purchases();
        }

        return $this->inertiaRender('Purchases/PurchaseList', [
            'purchases' => Inertia::defer($purchases),
            ...$sortState,
        ]);
    }

    public function revoke(Payment $payment, RevokePurchase $revokePurchase)
    {
        $this->requires(WebManagePermission::SHOP_EDIT);
        abort_unless($payment->isForShop(), 404);

        $revokePurchase->execute($payment, 'Revoked by staff');

        return back()->with(['success' => 'Purchase revoked successfully.']);
    }
}
