<?php

use App\Http\Controllers\Admin\Manage\Donations\DonationController;
use App\Http\Controllers\Admin\Manage\Donations\DonationPerkController;
use App\Http\Controllers\Admin\Manage\Shop\CosmeticController;
use App\Http\Controllers\Admin\Manage\Shop\CurrencyPaymentController;
use App\Http\Controllers\Admin\Manage\Shop\PerkController;
use App\Http\Controllers\Admin\Manage\Shop\ProductController;
use App\Http\Controllers\Admin\Manage\Shop\PurchaseController;
use App\Http\Controllers\Admin\Manage\Shop\ShopItemController;
use App\Http\Routes\RoutesWebAdmin;
use Illuminate\Support\Facades\Route;

Route::get('cosmetics', [CosmeticController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_COSMETICS_INDEX);
Route::get('cosmetics/create', [CosmeticController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_COSMETICS_CREATE);
Route::post('cosmetics', [CosmeticController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_COSMETICS_STORE);
Route::get('cosmetics/{cosmetic}/edit', [CosmeticController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_COSMETICS_EDIT);
Route::match(['PUT', 'PATCH'], 'cosmetics/{cosmetic}', [CosmeticController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_COSMETICS_UPDATE);

Route::get('perks', [PerkController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_PERKS_INDEX);
Route::get('perks/create', [PerkController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_PERKS_CREATE);
Route::post('perks', [PerkController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_PERKS_STORE);
Route::get('perks/{perk}/edit', [PerkController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_PERKS_EDIT);
Route::match(['PUT', 'PATCH'], 'perks/{perk}', [PerkController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_PERKS_UPDATE);
Route::delete('perks/{perk}', [PerkController::class, 'destroy'])
    ->name(RoutesWebAdmin::MANAGE_PERKS_DESTROY);

Route::get('products', [ProductController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_PRODUCTS_INDEX);
Route::get('products/create', [ProductController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_PRODUCTS_CREATE);
Route::post('products', [ProductController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_PRODUCTS_STORE);
Route::get('products/{product}/edit', [ProductController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_PRODUCTS_EDIT);
Route::match(['PUT', 'PATCH'], 'products/{product}', [ProductController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_PRODUCTS_UPDATE);

Route::get('shop-items', [ShopItemController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_SHOP_ITEMS_INDEX);
Route::get('shop-items/create', [ShopItemController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_SHOP_ITEMS_CREATE);
Route::post('shop-items', [ShopItemController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_SHOP_ITEMS_STORE);
Route::get('shop-items/{shop_item}/edit', [ShopItemController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_SHOP_ITEMS_EDIT);
Route::match(['PUT', 'PATCH'], 'shop-items/{shop_item}', [ShopItemController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_SHOP_ITEMS_UPDATE);

Route::get('purchases', [PurchaseController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_PURCHASES_INDEX);
Route::post('purchases/{purchase}/revoke', [PurchaseController::class, 'revoke'])
    ->name(RoutesWebAdmin::MANAGE_PURCHASES_REVOKE);

Route::get('currency-payments', [CurrencyPaymentController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_CURRENCY_PAYMENTS_INDEX);

Route::get('donations', [DonationController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_DONATIONS_INDEX);
Route::get('donations/create', [DonationController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_DONATIONS_CREATE);
Route::post('donations', [DonationController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_DONATIONS_STORE);
Route::get('donations/{donation}', [DonationController::class, 'show'])
    ->name(RoutesWebAdmin::MANAGE_DONATIONS_SHOW);
Route::get('donations/{donation}/edit', [DonationController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_DONATIONS_EDIT);
Route::match(['PUT', 'PATCH'], 'donations/{donation}', [DonationController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_DONATIONS_UPDATE);
Route::delete('donations/{donation}', [DonationController::class, 'destroy'])
    ->name(RoutesWebAdmin::MANAGE_DONATIONS_DESTROY);

Route::get('donation-perks', [DonationPerkController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_DONATION_PERKS_INDEX);
Route::get('donation-perks/create', [DonationPerkController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_DONATION_PERKS_CREATE);
Route::post('donation-perks', [DonationPerkController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_DONATION_PERKS_STORE);
Route::get('donation-perks/{donation_perk}/edit', [DonationPerkController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_DONATION_PERKS_EDIT);
Route::match(['PUT', 'PATCH'], 'donation-perks/{donation_perk}', [DonationPerkController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_DONATION_PERKS_UPDATE);
Route::delete('donation-perks/{donation_perk}', [DonationPerkController::class, 'destroy'])
    ->name(RoutesWebAdmin::MANAGE_DONATION_PERKS_DESTROY);
