<?php

namespace App\Http\Data\Admin\Auditing\ItemContentAudits;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminItemContentAuditListPageData extends Data
{
    /**
     * @param  array<string, mixed>  $records
     * @param  array{player: string, from: string, to: string, content_type: string, moderation_status: string, category: string, severity: string, content: string}  $filters
     * @param  list<string>  $contentTypes
     * @param  list<string>  $moderationStatuses
     * @param  list<string>  $severities
     */
    public function __construct(
        #[LiteralTypeScriptType('AdminPaginator<App.Http.Data.Admin.Auditing.ItemContentAudits.AdminItemContentAuditListData>')]
        public array $records,
        public array $filters,
        public array $contentTypes,
        public array $moderationStatuses,
        public array $severities,
    ) {}
}
