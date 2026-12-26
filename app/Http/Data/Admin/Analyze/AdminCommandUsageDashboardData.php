<?php

namespace App\Http\Data\Admin\Analyze;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminCommandUsageDashboardData extends Data
{
    /**
     * @param  array{current: array{executions: int, commands: int}, previous: array{executions: int, commands: int}|null}  $summary
     * @param  list<array{start: string, executions: int}>  $timeline  Hours start at a moment, days and weeks at a UTC calendar day
     * @param  list<array{actorType: string, executions: int}>  $actorTypes
     */
    public function __construct(
        public array $summary,
        #[LiteralTypeScriptType("'hour' | 'day' | 'week'")]
        public string $interval,
        public array $timeline,
        public array $actorTypes,
    ) {}
}
