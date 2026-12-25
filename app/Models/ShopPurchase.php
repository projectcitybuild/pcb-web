<?php

namespace App\Models;

use App\Core\Utilities\Traits\HasStaticTable;
use App\Domains\Shop\UseCases\BuyShopItem;
use App\Domains\Shop\UseCases\RevokePurchase;
use Database\Factories\ShopPurchaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A record that an account bought an item with in-game currency.
 *
 * @see BuyShopItem
 * @see RevokePurchase
 */
final class ShopPurchase extends Model
{
    /** @use HasFactory<ShopPurchaseFactory> */
    use HasFactory;
    use HasStaticTable;

    protected $table = 'shop_purchases';
    protected $fillable = [
        'account_id',
        'shop_item_id',
        'price',
        'idempotency_key',
        'revoked_at',
        'is_refunded',
    ];
    protected $casts = [
        'price' => 'integer',
        'revoked_at' => 'datetime',
        'is_refunded' => 'boolean',
    ];

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** @return BelongsTo<ShopItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(ShopItem::class, 'shop_item_id');
    }

    /** @return HasMany<PerkGrant, $this> */
    public function perkGrants(): HasMany
    {
        return $this->hasMany(PerkGrant::class);
    }
}
