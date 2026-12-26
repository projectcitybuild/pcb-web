<?php

namespace App\Http\Data\Admin\Analyze;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

/**
 * All amounts are in cents.
 */
final class AdminMonetizationPageData extends Data
{
    /**
     * @param  array{from: string, to: string}  $filters
     * @param  array{amountKept: int, amountReturned: int, payers: int, amountPerPayer: int|null, players: int, payingPlayers: int, regulars: int, payingRegulars: int}  $current
     * @param  array{amountKept: int, amountReturned: int, payers: int, amountPerPayer: int|null, players: int, payingPlayers: int, regulars: int, payingRegulars: int}  $previous
     * @param  list<array{start: string, donations: int, currency: int, newPayers: int, returningPayers: int}>  $timeline  Days and weeks start at a UTC calendar day
     * @param  array{paidInRange: int, paidBefore: int, neverPaid: int, notLinked: int}  $regulars  Each regular once
     * @param  list<array{minDays: int, maxDays: int|null, players: int, donated: int, boughtCurrency: int, paid: int, everPaid: int}>  $playFrequency  By days played in the 30 days up to the end of the range
     * @param  list<array{from: int, to: int|null, payers: int}>  $amounts  How much each payer paid in the range. `to` is not included
     */
    public function __construct(
        public array $filters,
        public array $current,
        public array $previous,
        #[LiteralTypeScriptType("'day' | 'week'")]
        public string $interval,
        public array $timeline,
        public array $regulars,
        public array $playFrequency,
        public array $amounts,
        /** Payments in the range that belong to no account, so they cannot be matched to a player. */
        public int $anonymousPayments,
    ) {}
}
