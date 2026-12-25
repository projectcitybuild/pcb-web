<?php

namespace App\Http\Data\Admin\Auditing\BackgroundJobs;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminBackgroundJobRunListPageData extends Data
{
    /**
     * @param  array<string, mixed>  $runs
     * @param  list<array{value: string, label: string}>  $queueOptions
     * @param  array{search: string, status: string, queue: string, job: string, from: string, to: string}  $filters  The dates are Y-m-d
     */
    public function __construct(
        public ?string $sort,
        #[LiteralTypeScriptType("'asc' | 'desc' | null")]
        public ?string $direction,
        #[LiteralTypeScriptType('AdminPaginator<App.Http.Data.Admin.Auditing.BackgroundJobs.AdminBackgroundJobRunListData>')]
        public array $runs,
        public array $queueOptions,
        public array $filters,
        public string $indexUrl,
    ) {}
}
