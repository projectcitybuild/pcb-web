<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminPlayerReportPageData extends Data
{
    public function __construct(
        public AdminPlayerReportData $report,
        public int $currentAccountId,
        public bool $canAssignCurrentAccount,
        public bool $canUpdate,
    ) {}
}
