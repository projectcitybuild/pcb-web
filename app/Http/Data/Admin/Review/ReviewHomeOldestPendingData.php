<?php

namespace App\Http\Data\Admin\Review;

use Spatie\LaravelData\Data;

/**
 * ISO 8601 arrival time of the longest-waiting item in each review queue.
 *
 * Keys match the shared pending-count props so the dashboard can pair them.
 * A queue is null when it is empty or the viewer may not see it.
 */
class ReviewHomeOldestPendingData extends Data
{
    public function __construct(
        public ?string $pending_appeals,
        public ?string $pending_build_rank_apps,
        public ?string $pending_player_reports,
        public ?string $pending_security_alerts,
        public ?string $pending_staff_apps,
    ) {}
}
