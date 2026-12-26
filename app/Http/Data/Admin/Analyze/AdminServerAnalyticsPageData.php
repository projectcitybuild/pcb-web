<?php

namespace App\Http\Data\Admin\Analyze;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminServerAnalyticsPageData extends Data
{
    /**
     * @param  array{from: string, to: string}  $filters
     * @param  list<array{start: string, players: int}>  $timeline  The most players online at once. Hours start at a moment, days and weeks at a UTC calendar day
     * @param  list<list<float|null>>  $busyHours  The average players online per weekday from Monday, then per UTC hour. Null outside the range
     * @param  array{totalSeconds: int, otherSeconds: int, worlds: list<array{uuid: string, name: string|null, seconds: int}>}  $worldPlayTime  Since tracking started, regardless of the filters
     * @param  array{survivalSeconds: int, creativeSeconds: int}  $gameModePlayTime  Since tracking started, regardless of the filters
     */
    public function __construct(
        public array $filters,
        #[LiteralTypeScriptType("'hour' | 'day' | 'week'")]
        public string $interval,
        public int $peak,
        public float $average,
        public array $timeline,
        public array $busyHours,
        public array $worldPlayTime,
        public array $gameModePlayTime,
    ) {}
}
