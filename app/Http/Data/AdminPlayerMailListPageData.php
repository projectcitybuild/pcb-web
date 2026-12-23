<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminPlayerMailListPageData extends Data
{
    /**
     * @param  array<string, mixed>  $broadcasts
     * @param  array{search: string, status: string}  $filters
     */
    public function __construct(
        public ?string $sort,
        #[LiteralTypeScriptType("'asc' | 'desc' | null")]
        public ?string $direction,
        #[LiteralTypeScriptType('AdminPaginator<App.Http.Data.PlayerMailBroadcastSummaryData>')]
        public array $broadcasts,
        public array $filters,
    ) {}
}
