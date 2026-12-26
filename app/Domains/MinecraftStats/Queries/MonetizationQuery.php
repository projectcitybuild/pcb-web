<?php

namespace App\Domains\MinecraftStats\Queries;

use App\Core\Data\DayRange;
use App\Models\Donation;
use App\Models\MinecraftPlayer;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Who pays, and how that relates to how much they play. A payment is a donation or a purchase of in-game currency.
 * Payments that were fully refunded or disputed do not count. All days are UTC calendar days.
 *
 * @phpstan-type PaymentRow array{accountId: int|null, day: string, isCurrency: bool, original: int, kept: int, isReversed: bool}
 * @phpstan-type Summary array{amountKept: int, amountReturned: int, payers: int, amountPerPayer: int|null, players: int, payingPlayers: int, regulars: int, payingRegulars: int}
 */
final readonly class MonetizationQuery
{
    /**
     * Ranges longer than these many days use wider columns, so that the graphs stay readable.
     */
    private const MAX_DAYS_BY_DAY = 92;

    /**
     * The fewest days played for each group of players, most frequent first.
     */
    private const PLAY_FREQUENCIES = [PlayerRetentionQuery::REGULAR_MIN_DAYS_PLAYED, 2, 1];

    /**
     * In cents, the start of each group of amounts.
     */
    private const AMOUNTS = [0, 1000, 2500, 5000, 10000];

    public function __construct(
        private DaysPlayedQuery $daysPlayed,
    ) {}

    /**
     * @return array{
     *     current: Summary,
     *     previous: Summary,
     *     interval: 'day'|'week',
     *     timeline: list<array{start: string, donations: int, currency: int, newPayers: int, returningPayers: int}>,
     *     regulars: array{paidInRange: int, paidBefore: int, neverPaid: int, notLinked: int},
     *     playFrequency: list<array{minDays: int, maxDays: int|null, players: int, donated: int, boughtCurrency: int, paid: int, everPaid: int}>,
     *     amounts: list<array{from: int, to: int|null, payers: int}>,
     *     anonymousPayments: int,
     * }
     */
    public function get(DayRange $range): array
    {
        $previousRange = new DayRange(
            $range->firstDay->subDays($range->days()),
            $range->lastDay->subDays($range->days()),
        );
        // The regulars of the previous period can have played before the period itself.
        $playedFrom = $previousRange->startsAt()->min($this->regularPeriodStart($previousRange));

        $daysPlayed = $this->daysPlayed->between($playedFrom, $range->endsAt());
        $accountIds = MinecraftPlayer::query()->whereNotNull('account_id')->toBase()->pluck('account_id', 'id')->all();
        $payments = $this->payments($previousRange->startsAt(), $range->endsAt());
        $paymentsInRange = $this->within($payments, $range);
        $firstPaidDays = $this->firstPaidDays($range->endsAt());
        $regulars = $this->playersByFrequency($range, $daysPlayed)[PlayerRetentionQuery::REGULAR_MIN_DAYS_PLAYED];
        $intervalDays = $range->days() <= self::MAX_DAYS_BY_DAY ? 1 : 7;

        return [
            'current' => $this->summary($range, $paymentsInRange, $daysPlayed, $accountIds),
            'previous' => $this->summary($previousRange, $this->within($payments, $previousRange), $daysPlayed, $accountIds),
            'interval' => $intervalDays === 1 ? 'day' : 'week',
            'timeline' => $this->timeline($range, $intervalDays, $paymentsInRange, $firstPaidDays),
            'regulars' => $this->regulars($regulars, $accountIds, $this->amountByPayer($paymentsInRange), $firstPaidDays),
            'playFrequency' => $this->playFrequency($range, $paymentsInRange, $daysPlayed, $accountIds, $firstPaidDays),
            'amounts' => $this->amounts($paymentsInRange),
            'anonymousPayments' => $paymentsInRange->where('isReversed', false)->whereNull('accountId')->count(),
        ];
    }

    /**
     * Includes the payments that were reversed. Staff can also add a donation by hand, which has no payment.
     *
     * @return Collection<int, PaymentRow>
     */
    private function payments(CarbonImmutable $from, CarbonImmutable $until): Collection
    {
        $payments = Payment::query()->where('created_at', '>=', $from)->where('created_at', '<', $until);
        $currencyPaymentIds = $payments->clone()->whereForCurrency()->pluck('id')->flip();

        return $payments->get()
            ->toBase()
            ->map(fn (Payment $payment): array => [
                'accountId' => $payment->account_id,
                'day' => $payment->created_at->toDateString(),
                'isCurrency' => $currencyPaymentIds->has($payment->id),
                'original' => $payment->originalAmount(),
                'kept' => $payment->amountKept(),
                'isReversed' => $payment->reversed_at !== null,
            ])
            ->concat(Donation::query()
                ->whereNull('payment_id')
                ->where('created_at', '>=', $from)
                ->where('created_at', '<', $until)
                ->get()
                ->toBase()
                ->map(fn (Donation $donation): array => [
                    'accountId' => $donation->account_id,
                    'day' => $donation->created_at->toDateString(),
                    'isCurrency' => false,
                    'original' => $donation->amount,
                    'kept' => $donation->amount,
                    'isReversed' => false,
                ]));
    }

    /**
     * @param  Collection<int, PaymentRow>  $payments
     * @return Collection<int, PaymentRow>
     */
    private function within(Collection $payments, DayRange $range): Collection
    {
        return $payments
            ->whereBetween('day', [$range->firstDay->toDateString(), $range->lastDay->toDateString()])
            ->values();
    }

    /**
     * @return array<int, string> The day of the first payment ever as `Y-m-d`, keyed by account
     */
    private function firstPaidDays(CarbonImmutable $until): array
    {
        $firstPaidDays = [];
        $sources = [
            Payment::query()->whereNull('reversed_at'),
            Donation::query()->whereNull('payment_id'),
        ];

        foreach ($sources as $query) {
            $days = $query->whereNotNull('account_id')
                ->where('created_at', '<', $until)
                ->groupBy('account_id')
                ->selectRaw('account_id, DATE(MIN(created_at)) AS first_day')
                ->toBase()
                ->pluck('first_day', 'account_id');

            foreach ($days as $accountId => $day) {
                $firstPaidDays[$accountId] = min($day, $firstPaidDays[$accountId] ?? $day);
            }
        }

        return $firstPaidDays;
    }

    /**
     * @param  Collection<int, PaymentRow>  $payments
     * @return array<int, int> What each account paid, without refunds
     */
    private function amountByPayer(Collection $payments): array
    {
        return $payments
            ->where('isReversed', false)
            ->whereNotNull('accountId')
            ->groupBy('accountId')
            ->map(fn (Collection $payments): int => $payments->sum('kept'))
            ->all();
    }

    /**
     * @param  Collection<int, PaymentRow>  $payments
     * @param  array<int, array<string, true>>  $daysPlayed
     * @param  array<int, int>  $accountIds
     * @return Summary
     */
    private function summary(DayRange $range, Collection $payments, array $daysPlayed, array $accountIds): array
    {
        $amountByPayer = $this->amountByPayer($payments);
        $players = $this->countDaysPlayed($daysPlayed, $range->firstDay, $range->lastDay);
        $regulars = $this->playersByFrequency($range, $daysPlayed)[PlayerRetentionQuery::REGULAR_MIN_DAYS_PLAYED];

        return [
            'amountKept' => $payments->sum('kept'),
            'amountReturned' => $payments->sum('original') - $payments->sum('kept'),
            'payers' => count($amountByPayer),
            'amountPerPayer' => $amountByPayer === [] ? null : (int) round(array_sum($amountByPayer) / count($amountByPayer)),
            'players' => count($players),
            'payingPlayers' => $this->countPaying(array_keys($players), $accountIds, $amountByPayer),
            'regulars' => count($regulars),
            'payingRegulars' => $this->countPaying($regulars, $accountIds, $amountByPayer),
        ];
    }

    /**
     * @param  Collection<int, PaymentRow>  $payments
     * @param  array<int, string>  $firstPaidDays
     * @return list<array{start: string, donations: int, currency: int, newPayers: int, returningPayers: int}>
     */
    private function timeline(DayRange $range, int $intervalDays, Collection $payments, array $firstPaidDays): array
    {
        $timeline = [];

        for ($offset = 0; $offset < $range->days(); $offset += $intervalDays) {
            $start = $range->firstDay->addDays($offset);
            $firstDay = $start->toDateString();
            $lastDay = $start->addDays($intervalDays - 1)->toDateString();
            $paymentsInPeriod = $payments->whereBetween('day', [$firstDay, $lastDay]);
            $payers = $this->amountByPayer($paymentsInPeriod);
            $returningPayers = count(array_filter(
                array_intersect_key($firstPaidDays, $payers),
                fn (string $day): bool => $day < $firstDay,
            ));

            $timeline[] = [
                'start' => $firstDay,
                'donations' => $paymentsInPeriod->where('isCurrency', false)->sum('kept'),
                'currency' => $paymentsInPeriod->where('isCurrency', true)->sum('kept'),
                'newPayers' => count($payers) - $returningPayers,
                'returningPayers' => $returningPayers,
            ];
        }

        return $timeline;
    }

    /**
     * @param  list<int>  $regulars
     * @param  array<int, int>  $accountIds
     * @param  array<int, int>  $amountByPayer
     * @param  array<int, string>  $firstPaidDays
     * @return array{paidInRange: int, paidBefore: int, neverPaid: int, notLinked: int}
     */
    private function regulars(array $regulars, array $accountIds, array $amountByPayer, array $firstPaidDays): array
    {
        $linked = count(array_intersect_key(array_flip($regulars), $accountIds));
        $paidInRange = $this->countPaying($regulars, $accountIds, $amountByPayer);
        $everPaid = $this->countPaying($regulars, $accountIds, $firstPaidDays);

        return [
            'paidInRange' => $paidInRange,
            'paidBefore' => $everPaid - $paidInRange,
            'neverPaid' => $linked - $everPaid,
            'notLinked' => count($regulars) - $linked,
        ];
    }

    /**
     * @param  Collection<int, PaymentRow>  $payments
     * @param  array<int, array<string, true>>  $daysPlayed
     * @param  array<int, int>  $accountIds
     * @param  array<int, string>  $firstPaidDays
     * @return list<array{minDays: int, maxDays: int|null, players: int, donated: int, boughtCurrency: int, paid: int, everPaid: int}>
     */
    private function playFrequency(DayRange $range, Collection $payments, array $daysPlayed, array $accountIds, array $firstPaidDays): array
    {
        $donors = $this->amountByPayer($payments->where('isCurrency', false));
        $buyers = $this->amountByPayer($payments->where('isCurrency', true));
        $groups = [];
        $maxDays = null;

        foreach ($this->playersByFrequency($range, $daysPlayed) as $minDays => $playerIds) {
            $groups[] = [
                'minDays' => $minDays,
                'maxDays' => $maxDays,
                'players' => count($playerIds),
                'donated' => $this->countPaying($playerIds, $accountIds, $donors),
                'boughtCurrency' => $this->countPaying($playerIds, $accountIds, $buyers),
                'paid' => $this->countPaying($playerIds, $accountIds, $donors + $buyers),
                'everPaid' => $this->countPaying($playerIds, $accountIds, $firstPaidDays),
            ];
            $maxDays = $minDays - 1;
        }

        return $groups;
    }

    /**
     * @param  Collection<int, PaymentRow>  $payments
     * @return list<array{from: int, to: int|null, payers: int}>
     */
    private function amounts(Collection $payments): array
    {
        $amounts = $this->amountByPayer($payments);

        return array_map(function (int $index) use ($amounts): array {
            $from = self::AMOUNTS[$index];
            $to = self::AMOUNTS[$index + 1] ?? null;

            return [
                'from' => $from,
                'to' => $to,
                'payers' => count(array_filter($amounts, fn (int $amount): bool => $amount >= $from && ($to === null || $amount < $to))),
            ];
        }, array_keys(self::AMOUNTS));
    }

    /**
     * The players of each group, by how often they played in the regular period that ends with the range.
     *
     * @param  array<int, array<string, true>>  $daysPlayed
     * @return array<int, list<int>> Player IDs, keyed by the fewest days played in the group
     */
    private function playersByFrequency(DayRange $range, array $daysPlayed): array
    {
        $groups = array_fill_keys(self::PLAY_FREQUENCIES, []);

        foreach ($this->countDaysPlayed($daysPlayed, $this->regularPeriodStart($range), $range->lastDay) as $playerId => $days) {
            foreach (self::PLAY_FREQUENCIES as $minDays) {
                if ($days >= $minDays) {
                    $groups[$minDays][] = $playerId;
                    break;
                }
            }
        }

        return $groups;
    }

    /**
     * @param  array<int, array<string, true>>  $daysPlayed
     * @return array<int, int> How many days each player played, without the players who did not play
     */
    private function countDaysPlayed(array $daysPlayed, CarbonImmutable $firstDay, CarbonImmutable $lastDay): array
    {
        $first = $firstDay->toDateString();
        $last = $lastDay->toDateString();

        return array_filter(array_map(
            fn (array $days): int => count(array_filter(
                array_keys($days),
                fn (string $day): bool => $day >= $first && $day <= $last,
            )),
            $daysPlayed,
        ));
    }

    /**
     * @param  list<int>  $playerIds
     * @param  array<int, int>  $accountIds
     * @param  array<int, mixed>  $payers  Keyed by account
     */
    private function countPaying(array $playerIds, array $accountIds, array $payers): int
    {
        return count(array_filter(
            $playerIds,
            fn (int $playerId): bool => isset($accountIds[$playerId], $payers[$accountIds[$playerId]]),
        ));
    }

    private function regularPeriodStart(DayRange $range): CarbonImmutable
    {
        return $range->lastDay->subDays(PlayerRetentionQuery::REGULAR_PERIOD_DAYS - 1)->startOfDay();
    }
}
