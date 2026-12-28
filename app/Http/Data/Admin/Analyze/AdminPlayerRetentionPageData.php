<?php

namespace App\Http\Data\Admin\Analyze;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminPlayerRetentionPageData extends Data
{
    /**
     * @param  array{from: string, to: string}  $filters
     * @param  array{dailyActive: float, weeklyActive: int, monthlyActive: int, newPlayers: int, returningPlayers: int, medianSessionSeconds: int|null}  $current
     * @param  array{dailyActive: float, weeklyActive: int, monthlyActive: int, newPlayers: int, returningPlayers: int, medianSessionSeconds: int|null}  $previous
     * @param  list<array{start: string, newPlayers: int, returningPlayers: int}>  $timeline  Days and weeks start at a UTC calendar day
     * @param  array{linked: int, notLinked: int}  $accounts  The players of the range, by whether they have an account now
     * @param  list<array{week: string, players: int, day1: int|null, day7: int|null, day30: int|null}>  $cohorts  The most recent weeks, regardless of the filters
     * @param  array{players: int, day1: int, day7: int, day30: int}  $retentionFunnel  The cohorts for which every window has passed
     * @param  array{total: int, players: list<array{id: int, name: string|null, uuid: string, daysPlayed: int, lastPlayedAt: string}>}  $lapsedRegulars  As of today, regardless of the filters
     */
    public function __construct(
        public array $filters,
        public array $current,
        public array $previous,
        #[LiteralTypeScriptType("'day' | 'week'")]
        public string $interval,
        public array $timeline,
        public array $accounts,
        public array $cohorts,
        public array $retentionFunnel,
        public array $lapsedRegulars,
    ) {}
}
