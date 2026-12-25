<?php

namespace App\Http\Data\Admin\Auditing\BackgroundJobs;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminBackgroundJobHealthData extends Data
{
    /**
     * @param  list<AdminBackgroundJobHealthIssueData>  $issues
     */
    public function __construct(
        #[LiteralTypeScriptType("'healthy' | 'warning' | 'critical'")]
        public string $status,
        public array $issues,
        public ?int $waiting,
        public ?int $running,
    ) {}
}
