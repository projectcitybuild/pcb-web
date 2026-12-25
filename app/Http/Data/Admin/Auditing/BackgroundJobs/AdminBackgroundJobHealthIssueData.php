<?php

namespace App\Http\Data\Admin\Auditing\BackgroundJobs;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminBackgroundJobHealthIssueData extends Data
{
    /**
     * @param  string|null  $page  The page that shows what is behind this issue, if any
     * @param  array<string, string>  $filters  Run list filters, when the page is the run list
     */
    public function __construct(
        #[LiteralTypeScriptType("'warning' | 'critical'")]
        public string $severity,
        public string $message,
        #[LiteralTypeScriptType("'runs' | 'scheduled-tasks' | null")]
        public ?string $page,
        public array $filters,
    ) {}
}
