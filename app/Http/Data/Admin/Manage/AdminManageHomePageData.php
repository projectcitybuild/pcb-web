<?php

namespace App\Http\Data\Admin\Manage;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

final class AdminManageHomePageData extends Data
{
    /**
     * @param  list<ManageHomeRecentActivityData>  $recentActivities
     */
    public function __construct(
        public array $recentActivities,
        public string|Optional $activityUrl,
    ) {}
}
