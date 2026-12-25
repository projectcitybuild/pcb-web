<?php

namespace App\Domains\Shop\UseCases;

use App\Core\Domains\Auditing\AuditEventRecorder;
use App\Models\ShopItem;
use App\Models\ShopItemPerk;
use Illuminate\Support\Facades\DB;

final class SaveShopItem
{
    public function __construct(
        private readonly AuditEventRecorder $auditEventRecorder,
    ) {}

    /**
     * @param  array{name: string, description?: string|null, price: int, is_listed: bool}  $attributes
     * @param  list<array{perk_id: int, duration_months: int|null}>  $perks
     */
    public function execute(ShopItem $item, array $attributes, array $perks): void
    {
        DB::transaction(function () use ($item, $attributes, $perks): void {
            $item->fill($attributes)->save();
            $this->replacePerks($item, $perks);
        });
    }

    /**
     * @param  list<array{perk_id: int, duration_months: int|null}>  $perks
     */
    private function replacePerks(ShopItem $item, array $perks): void
    {
        $before = $this->describePerks($item);
        $item->perks()->delete();
        $item->perks()->createMany($perks);
        $after = $this->describePerks($item);

        if ($before !== $after) {
            $this->auditEventRecorder->record(
                subject: $item,
                event: 'sync',
                oldValues: ['perks' => $before],
                newValues: ['perks' => $after],
            );
        }
    }

    /**
     * @return list<string>
     */
    private function describePerks(ShopItem $item): array
    {
        return $item->perks()
            ->with('perk')
            ->orderBy('perk_id')
            ->get()
            ->map(fn (ShopItemPerk $itemPerk): string => "{$itemPerk->perk->name} ({$itemPerk->durationLabel()})")
            ->all();
    }
}
