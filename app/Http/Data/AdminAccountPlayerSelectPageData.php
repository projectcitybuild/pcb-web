<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminAccountPlayerSelectPageData extends Data
{
    public function __construct(
        public int $account_id,
    ) {}
}
