<?php

namespace App\Http\Controllers\Admin\Manage\Shop;

use App\Core\Domains\Payment\Data\ProductKind;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Domains\Shop\UseCases\SaveCurrencyPack;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Shop\AdminProductData;
use App\Http\Data\Admin\Manage\Shop\AdminProductEditPageData;
use App\Http\Requests\Admin\Manage\ProductRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\StripeProduct;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Response;

/**
 * Manages the packs of in-game currency that players buy with real money. Donation products are not managed here.
 *
 * A pack cannot be deleted, because a checkout that is still open would then have no matching product.
 */
class ProductController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function index(Request $request): Response|LengthAwarePaginator
    {
        $this->requires(WebManagePermission::SHOP_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'name' => 'name',
            'currency_amount' => 'currency_amount',
            'price' => 'unit_amount',
            'is_listed' => 'is_listed',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $products = function () use ($sortableColumns, $sortState) {
            $query = StripeProduct::whereForCurrency();
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'name', 'asc');

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'Products/ProductList',
            prop: 'products',
            paginate: $products,
            toData: fn (StripeProduct $product): AdminProductData => AdminProductData::fromModel($product),
            props: $sortState,
        );
    }

    public function create(): Response
    {
        $this->requires(WebManagePermission::SHOP_EDIT);

        return $this->inertiaRender('Products/ProductCreate');
    }

    public function store(ProductRequest $request, SaveCurrencyPack $saveCurrencyPack): RedirectResponse
    {
        $saveCurrencyPack->create(
            priceId: $request->validated('price_id'),
            currencyAmount: $request->integer('currency_amount'),
            attributes: $request->productAttributes(),
        );

        return to_route(RoutesWebAdmin::MANAGE_PRODUCTS_INDEX)
            ->with(['success' => 'Currency pack created successfully.']);
    }

    public function edit(StripeProduct $product): Response
    {
        $this->requires(WebManagePermission::SHOP_EDIT);
        abort_if($product->kind !== ProductKind::CURRENCY, 404);

        return $this->inertiaRender('Products/ProductEdit', new AdminProductEditPageData(
            product: AdminProductData::fromModel($product),
        ));
    }

    public function update(ProductRequest $request, StripeProduct $product, SaveCurrencyPack $saveCurrencyPack): RedirectResponse
    {
        abort_if($product->kind !== ProductKind::CURRENCY, 404);

        $saveCurrencyPack->update($product, $request->productAttributes());

        return to_route(RoutesWebAdmin::MANAGE_PRODUCTS_INDEX)
            ->with(['success' => 'Currency pack updated successfully.']);
    }
}
