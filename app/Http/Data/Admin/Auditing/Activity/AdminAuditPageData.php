<?php

namespace App\Http\Data\Admin\Auditing\Activity;

use Spatie\LaravelData\Data;

final class AdminAuditPageData extends Data
{
    public function __construct(
        public AdminAuditDetailData $audit,
        public string $indexUrl,
    ) {}
}
