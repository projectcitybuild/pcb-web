<?php

namespace App\Http\Controllers\Admin\Manage\Shop;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Shop\AdminCurrencyPaymentData;
use App\Models\Payment;
use App\Models\StripeProduct;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Inertia\Response;

/**
 * Shows the real money that was paid for in-game currency.
 */
class CurrencyPaymentController extends WebController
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

        $payments = function () use ($sortableColumns, $sortState) {
            $query = Payment::whereForCurrency()->with(['account:id,username', 'currencyTransactions']);
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'CurrencyPayments/CurrencyPaymentList',
            prop: 'payments',
            paginate: $payments,
            toData: fn (Payment $payment): AdminCurrencyPaymentData => AdminCurrencyPaymentData::fromModel(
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
        return once(fn (): Collection => StripeProduct::whereForCurrency()->pluck('name', 'price_id'));
    }
}
