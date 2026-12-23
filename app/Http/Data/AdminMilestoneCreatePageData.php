<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminMilestoneCreatePageData extends Data
{
    /**
     * @param  list<AdminMilestoneTypeData>  $types
     */
    public function __construct(
        public array $types,
    ) {}
}
