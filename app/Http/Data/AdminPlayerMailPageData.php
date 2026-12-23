<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminPlayerMailPageData extends Data
{
    public function __construct(
        public PlayerMailBroadcastPageData $broadcast,
        public int $audienceEstimate,
        public string $backUrl,
    ) {}
}
