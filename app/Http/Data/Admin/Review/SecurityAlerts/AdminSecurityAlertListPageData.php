<?php

namespace App\Http\Data\Admin\Review\SecurityAlerts;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminSecurityAlertListPageData extends Data
{
    /**
     * @param  array<string, mixed>  $alerts
     * @param  array{status: string, severity: string, type: string, player: string, assigned_to: string}  $filters
     * @param  list<string>  $typeOptions
     * @param  list<array{id: int, name: string}>  $staffOptions
     */
    public function __construct(
        #[LiteralTypeScriptType('AdminPaginator<App.Http.Data.Admin.Review.SecurityAlerts.AdminSecurityAlertListData>')]
        public array $alerts,
        public array $filters,
        public array $typeOptions,
        public array $staffOptions,
    ) {}
}
