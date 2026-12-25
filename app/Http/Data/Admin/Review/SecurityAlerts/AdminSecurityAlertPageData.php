<?php

namespace App\Http\Data\Admin\Review\SecurityAlerts;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminSecurityAlertPageData extends Data
{
    /**
     * @param  list<array{id: int, event: string, created_at: string}>  $relatedAudits
     */
    public function __construct(
        public AdminSecurityAlertData $alert,
        #[LiteralTypeScriptType('Array<{ id: number; event: string; created_at: string }>')]
        public array $relatedAudits,
        public bool $canUpdate,
    ) {}
}
