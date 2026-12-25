<?php

namespace App\Http\Data\Admin\Review;

use Spatie\LaravelData\Data;

final class AdminReviewHomePageData extends Data
{
    public function __construct(
        public ReviewHomeOldestPendingData $oldestPending,
    ) {}
}
