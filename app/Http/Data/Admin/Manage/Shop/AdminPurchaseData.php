<?php

namespace App\Http\Data\Admin\Manage\Shop;

use App\Models\ShopPurchase;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

class AdminPurchaseData extends Data
{
    /**
     * @param  int  $price  In-game currency
     * @param  string  $status  delivered, refunded or revoked
     */
    public function __construct(
        public int $id,
        public int $account_id,
        public ?string $account_username,
        public string $item_name,
        public int $price,
        public string $status,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $created_at,
    ) {}

    public static function fromModel(ShopPurchase $purchase): self
    {
        return new self(
            id: $purchase->id,
            account_id: $purchase->account_id,
            account_username: $purchase->account?->username,
            item_name: $purchase->item->name,
            price: $purchase->price,
            status: match (true) {
                $purchase->revoked_at === null => 'delivered',
                $purchase->is_refunded => 'refunded',
                default => 'revoked',
            },
            created_at: $purchase->created_at,
        );
    }
}
