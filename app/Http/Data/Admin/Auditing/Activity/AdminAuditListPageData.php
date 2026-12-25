<?php

namespace App\Http\Data\Admin\Auditing\Activity;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminAuditListPageData extends Data
{
    /**
     * @param  array<string, mixed>  $audits
     * @param  list<AdminAuditTypeData>  $auditableTypes
     * @param  list<string>  $auditEvents
     * @param  array{auditable_type: string, audit_event: string}  $filters
     */
    public function __construct(
        public ?string $sort,
        #[LiteralTypeScriptType("'asc' | 'desc' | null")]
        public ?string $direction,
        #[LiteralTypeScriptType('AdminPaginator<App.Http.Data.Admin.Auditing.Activity.AdminAuditListEntryData>')]
        public array $audits,
        public array $auditableTypes,
        public array $auditEvents,
        public array $filters,
        public string $indexUrl,
    ) {}
}
