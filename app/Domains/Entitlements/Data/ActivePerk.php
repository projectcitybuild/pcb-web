<?php

namespace App\Domains\Entitlements\Data;

use App\Models\Perk;
use Illuminate\Support\Carbon;

/**
 * A perk the account has right now, with all of its grants combined.
 */
final readonly class ActivePerk
{
    /**
     * @param  Carbon|null  $endsAt  When the last grant stops applying, or null if one is permanent
     */
    public function __construct(
        public Perk $perk,
        public int $quantity,
        public ?Carbon $endsAt,
    ) {}
}
