<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminReviewHomePageData extends Data
{
    public function __construct(
        public ReviewHomeOldestPendingData $oldestPending,
    ) {}
}
