<?php

namespace App\Http\Data\Admin\Manage\Accounts;

use App\Models\AccountMilestone;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

class AdminAccountMilestoneData extends Data
{
    public function __construct(
        public int $id,
        public string $type_label,
        public string $requirement,
        public string $display_name,
        public string $unicode_icon,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public CarbonInterface $reached_at,
    ) {}

    public static function fromModel(AccountMilestone $accountMilestone): self
    {
        $milestone = $accountMilestone->milestone;

        return new self(
            id: $accountMilestone->id,
            type_label: $milestone->type->label(),
            requirement: $milestone->type->describe($milestone->threshold),
            display_name: $milestone->display_name,
            unicode_icon: $milestone->unicode_icon,
            reached_at: $accountMilestone->reached_at,
        );
    }
}
