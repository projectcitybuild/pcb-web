<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminPlayerReportListPageData extends Data
{
    /**
     * @param  array<string, mixed>  $reports
     * @param  array{status: string}  $filters
     */
    public function __construct(
        #[LiteralTypeScriptType('AdminPaginator<App.Http.Data.AdminPlayerReportData>')]
        public array $reports,
        public array $filters,
    ) {}
}
