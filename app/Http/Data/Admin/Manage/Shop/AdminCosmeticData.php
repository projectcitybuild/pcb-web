<?php

namespace App\Http\Data\Admin\Manage\Shop;

use App\Domains\Cosmetics\Data\CosmeticSlot;
use App\Domains\Cosmetics\Data\CosmeticStatus;
use App\Models\Cosmetic;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

/**
 * A cosmetic with its newest revision, which can be a draft that players don't see yet.
 */
final class AdminCosmeticData extends Data
{
    /**
     * @param  array<string, mixed>  $settings
     */
    public function __construct(
        public int $id,
        public string $key,
        public CosmeticSlot $slot,
        public string $slot_label,
        public string $name,
        #[LiteralTypeScriptType('Record<string, JsonValue>')]
        public array $settings,
        public CosmeticStatus $status,
        public string $status_label,
    ) {}

    public static function fromModel(Cosmetic $cosmetic): self
    {
        $slot = CosmeticSlot::fromCosmeticId($cosmetic->key);
        $status = CosmeticStatus::of($cosmetic);

        return new self(
            id: $cosmetic->id,
            key: $cosmetic->key,
            slot: $slot,
            slot_label: $slot->label(),
            name: $cosmetic->latestRevision->name,
            settings: $cosmetic->latestRevision->settings,
            status: $status,
            status_label: $status->label(),
        );
    }
}
