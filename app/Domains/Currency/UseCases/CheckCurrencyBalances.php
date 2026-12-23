<?php

namespace App\Domains\Currency\UseCases;

use App\Domains\Currency\Data\BalanceMismatch;
use App\Domains\SecurityAlerts\Data\SecurityAlertData;
use App\Domains\SecurityAlerts\Data\SecurityAlertSeverity;
use App\Domains\SecurityAlerts\Services\SecurityAlertService;
use App\Models\Account;
use App\Models\CurrencyTransaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Alerts staff to balances that differ from the sum of their transactions. It never corrects them, because the
 * cause has to be understood first.
 */
final class CheckCurrencyBalances
{
    private const ALERT_TYPE = 'currency.balance_mismatch';
    private const MAX_ACCOUNTS_IN_ALERT = 50;

    public function __construct(
        private readonly SecurityAlertService $securityAlertService,
    ) {}

    /**
     * @return Collection<int, BalanceMismatch>
     */
    public function execute(): Collection
    {
        $mismatches = $this->findMismatches();

        if ($mismatches->isNotEmpty()) {
            $this->alert($mismatches);
        }

        return $mismatches;
    }

    /**
     * Uses a single query, so that balances and transactions are read from the same moment.
     *
     * @return Collection<int, BalanceMismatch>
     */
    private function findMismatches(): Collection
    {
        $totals = CurrencyTransaction::query()
            ->selectRaw('account_id, SUM(amount) AS total')
            ->groupBy('account_id');

        return Account::query()
            ->leftJoinSub($totals, 'ledger', 'ledger.account_id', '=', 'accounts.id')
            ->whereRaw('accounts.currency_balance <> COALESCE(ledger.total, 0)')
            ->orderBy('accounts.id')
            ->selectRaw('accounts.id, accounts.currency_balance, COALESCE(ledger.total, 0) AS ledger_total')
            ->toBase()
            ->get()
            ->map(fn (object $row): BalanceMismatch => new BalanceMismatch(
                accountId: (int) $row->id,
                balance: (int) $row->currency_balance,
                ledgerTotal: (int) $row->ledger_total,
            ));
    }

    /**
     * Raises one alert for all accounts, so that a widespread fault does not flood staff. It is grouped with an
     * earlier alert that is still open.
     *
     * @param  Collection<int, BalanceMismatch>  $mismatches
     */
    private function alert(Collection $mismatches): void
    {
        $this->securityAlertService->createOrGroup(new SecurityAlertData(
            eventId: (string) Str::uuid(),
            type: self::ALERT_TYPE,
            detector: 'currency-balance-check',
            severity: SecurityAlertSeverity::HIGH,
            occurredAt: now()->toImmutable()->utc(),
            playerUuid: null,
            playerName: null,
            title: 'In-game currency balances do not match their transactions',
            description: 'Balances were changed without a transaction, or transactions were altered. Run "php artisan currency:check" for the current list.',
            deduplicationKey: self::ALERT_TYPE,
            evidence: [
                'account_count' => $mismatches->count(),
                'accounts' => $mismatches
                    ->take(self::MAX_ACCOUNTS_IN_ALERT)
                    ->map(fn (BalanceMismatch $mismatch): array => [
                        'account_id' => $mismatch->accountId,
                        'balance' => $mismatch->balance,
                        'ledger_total' => $mismatch->ledgerTotal,
                    ])
                    ->all(),
            ],
        ));
    }
}
