<?php

namespace App\Http\Data\Admin\Auditing\CommandExecutions;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminCommandExecutionListPageData extends Data
{
    /**
     * @param  array<string, mixed>  $executions
     * @param  array{search: string, actor_type: string, outcome: string}  $filters
     */
    public function __construct(
        public ?string $sort,
        #[LiteralTypeScriptType("'asc' | 'desc' | null")]
        public ?string $direction,
        #[LiteralTypeScriptType('AdminPaginator<App.Http.Data.Admin.Auditing.CommandExecutions.AdminCommandExecutionData & { player: string | null }>')]
        public array $executions,
        public array $filters,
        public string $indexUrl,
    ) {}
}
