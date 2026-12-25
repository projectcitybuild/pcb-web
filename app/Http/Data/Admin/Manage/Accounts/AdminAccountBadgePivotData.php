<?php

namespace App\Http\Data\Admin\Manage\Accounts;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\LaravelData\Data;

class AdminAccountBadgePivotData extends Data
{
    public function __construct(
        public int $account_id,
        public int $badge_id,
    ) {}

    public static function fromModel(Pivot $pivot): self
    {
        return new self(
            account_id: $pivot->getAttribute('account_id'),
            badge_id: $pivot->getAttribute('badge_id'),
        );
    }
}
