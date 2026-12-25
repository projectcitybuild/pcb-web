<?php

namespace App\Models;

use App\Core\Utilities\Traits\HasStaticTable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A perk granted to an account that buys the item.
 */
final class ShopItemPerk extends Model
{
    use HasStaticTable;

    protected $table = 'shop_item_perks';
    protected $fillable = [
        'shop_item_id',
        'perk_id',
        'duration_months',
    ];
    protected $casts = [
        'duration_months' => 'integer',
    ];
    public $timestamps = false;

    /** @return BelongsTo<ShopItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(ShopItem::class, 'shop_item_id');
    }

    /** @return BelongsTo<Perk, $this> */
    public function perk(): BelongsTo
    {
        return $this->belongsTo(Perk::class);
    }

    public function durationLabel(): string
    {
        return match ($this->duration_months) {
            null => 'Permanent',
            1 => '1 month',
            default => "{$this->duration_months} months",
        };
    }
}
