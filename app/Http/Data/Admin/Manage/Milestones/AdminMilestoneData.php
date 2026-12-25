<?php

namespace App\Http\Data\Admin\Manage\Milestones;

use App\Domains\Milestones\Data\MilestoneType;
use App\Models\Milestone;
use Spatie\LaravelData\Data;

class AdminMilestoneData extends Data
{
    /**
     * @param  string  $requirement  The threshold with its unit, such as "5 years"
     * @param  int  $accounts_count  How many accounts have reached the milestone
     */
    public function __construct(
        public int $id,
        public MilestoneType $type,
        public string $type_label,
        public int $threshold,
        public string $requirement,
        public string $display_name,
        public string $unicode_icon,
        public int $accounts_count,
    ) {}

    /**
     * @param  Milestone  $milestone  Loaded with the number of account milestones
     */
    public static function fromModel(Milestone $milestone): self
    {
        return new self(
            id: $milestone->id,
            type: $milestone->type,
            type_label: $milestone->type->label(),
            threshold: $milestone->threshold,
            requirement: $milestone->type->describe($milestone->threshold),
            display_name: $milestone->display_name,
            unicode_icon: $milestone->unicode_icon,
            accounts_count: (int) $milestone->account_milestones_count,
        );
    }
}
