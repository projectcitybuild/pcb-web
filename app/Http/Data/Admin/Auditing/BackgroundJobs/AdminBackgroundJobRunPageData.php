<?php

namespace App\Http\Data\Admin\Auditing\BackgroundJobs;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminBackgroundJobRunPageData extends Data
{
    /**
     * @param  array{url: string, label: string}  $back_link
     * @param  list<AdminRecentBackgroundJobRunData>  $recent_runs  Other runs of the same job, newest first
     */
    public function __construct(
        public bool $can_retry,
        #[LiteralTypeScriptType('{ url: string; label: string }')]
        public array $back_link,
        public array $recent_runs,
        public AdminBackgroundJobRunData $run,
    ) {}
}
