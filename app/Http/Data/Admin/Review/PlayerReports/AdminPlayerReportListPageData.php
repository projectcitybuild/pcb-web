<?php

namespace App\Http\Data\Admin\Review\PlayerReports;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminPlayerReportListPageData extends Data
{
    /**
     * @param  array<string, mixed>  $reports
     * @param  array{status: string}  $filters
     */
    public function __construct(
        #[LiteralTypeScriptType('AdminPaginator<App.Http.Data.Admin.Review.PlayerReports.AdminPlayerReportData>')]
        public array $reports,
        public array $filters,
    ) {}
}
