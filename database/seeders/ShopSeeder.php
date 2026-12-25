<?php

namespace Database\Seeders;

use App\Core\Domains\Payment\Data\ProductKind;
use App\Domains\Cosmetics\Data\CosmeticSlot;
use App\Models\Cosmetic;
use App\Models\Perk;
use App\Models\ShopItem;
use App\Models\StripeProduct;
use Illuminate\Database\Seeder;

/**
 * Fills the shop with every cosmetic, each as its own item, and with packs of in-game currency. The packs have no
 * price in Stripe, so buying them fails.
 *
 * Can run more than once: `php artisan db:seed --class=ShopSeeder`
 */
class ShopSeeder extends Seeder
{
    public function run(): void
    {
        $this->createCurrencyPack('Small pack', currencyAmount: 500, unitAmount: 500);
        $this->createCurrencyPack('Medium pack', currencyAmount: 1100, unitAmount: 1000);
        $this->createCurrencyPack('Large pack', currencyAmount: 2400, unitAmount: 2000);

        foreach (Cosmetic::with('publishedRevision')->orderBy('sort_order')->get() as $cosmetic) {
            $slot = CosmeticSlot::fromCosmeticId($cosmetic->key);
            $this->createItem(
                name: "{$slot->label()}: {$cosmetic->publishedRevision->name}",
                description: null,
                price: 300,
                durationMonths: null,
                cosmetic: $cosmetic,
            );
        }

        $this->createItem(
            name: 'Extra homes',
            description: 'Room for more places to come back to.',
            price: 400,
            durationMonths: 1,
            additionalHomes: 5,
        );
    }

    private function createItem(
        string $name,
        ?string $description,
        int $price,
        ?int $durationMonths,
        ?Cosmetic $cosmetic = null,
        int $additionalHomes = 0,
    ): void {
        $perk = Perk::firstWhere('name', $name) ?? Perk::factory()->create([
            'name' => $name,
            'description' => null,
            'additional_homes' => $additionalHomes,
        ]);
        $perk->cosmetics()->sync($cosmetic === null ? [] : [$cosmetic->id]);

        $item = ShopItem::updateOrCreate(['name' => $name], [
            'description' => $description,
            'price' => $price,
            'is_listed' => true,
        ]);
        $item->perks()->updateOrCreate(['perk_id' => $perk->id], ['duration_months' => $durationMonths]);
    }

    private function createCurrencyPack(string $name, int $currencyAmount, int $unitAmount): void
    {
        StripeProduct::updateOrCreate(['price_id' => "price_seeded_currency_{$currencyAmount}"], [
            'product_id' => "prod_seeded_currency_{$currencyAmount}",
            'kind' => ProductKind::CURRENCY,
            'name' => $name,
            'currency_amount' => $currencyAmount,
            'unit_amount' => $unitAmount,
            'currency' => 'usd',
            'is_listed' => true,
        ]);
    }
}
