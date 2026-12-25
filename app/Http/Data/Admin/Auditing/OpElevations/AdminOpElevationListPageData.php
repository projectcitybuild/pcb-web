<?php

namespace App\Http\Data\Admin\Auditing\OpElevations;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminOpElevationListPageData extends Data
{
    /**
     * @param  array<string, mixed>  $elevations
     */
    public function __construct(
        public ?string $sort,
        #[LiteralTypeScriptType("'asc' | 'desc' | null")]
        public ?string $direction,
        #[LiteralTypeScriptType('AdminPaginator<App.Http.Data.Admin.Auditing.OpElevations.AdminPlayerOpElevationData>')]
        public array $elevations,
    ) {}
}
