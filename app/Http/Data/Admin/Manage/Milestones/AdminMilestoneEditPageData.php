<?php

namespace App\Http\Data\Admin\Manage\Milestones;

use Spatie\LaravelData\Data;

final class AdminMilestoneEditPageData extends Data
{
    /**
     * @param  list<AdminMilestoneTypeData>  $types
     */
    public function __construct(
        public AdminMilestoneData $milestone,
        public array $types,
    ) {}
}
