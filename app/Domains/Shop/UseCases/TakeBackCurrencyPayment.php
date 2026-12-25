<?php

namespace App\Domains\Shop\UseCases;

use App\Domains\Currency\Data\CurrencyEntry;
use App\Domains\Currency\Data\CurrencySource;
use App\Domains\Currency\UseCases\DebitCurrency;
use App\Domains\SecurityAlerts\Data\SecurityAlertData;
use App\Domains\SecurityAlerts\Data\SecurityAlertSeverity;
use App\Domains\SecurityAlerts\Services\SecurityAlertService;
use App\Models\Account;
use App\Models\CurrencyTransaction;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class TakeBackCurrencyPayment
{
    public function __construct(
        private readonly DebitCurrency $debitCurrency,
        private readonly SecurityAlertService $securityAlertService,
    ) {}

    /**
     * Takes back the currency of a payment whose money was returned. A balance can't go below zero, so staff get an
     * alert if the buyer already spent some of it.
     */
    public function execute(Payment $payment, string $reason): void
    {
        DB::transaction(function () use ($payment, $reason): void {
            // Serialises this with the crediting of the payment
            Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            // Locking reads also see changes committed after this transaction's snapshot was taken
            $credit = CurrencyTransaction::where('idempotency_key', "payment:{$payment->id}")->lockForUpdate()->first();
            if ($credit === null) {
                return;
            }

            $account = Account::whereKey($credit->account_id)->lockForUpdate()->firstOrFail();
            $amount = min($credit->amount, $account->currency_balance);
            if ($amount > 0) {
                $this->debitCurrency->execute($account, $amount, new CurrencyEntry(
                    source: CurrencySource::PAYMENT_REVERSAL,
                    idempotencyKey: "payment-reversal:{$payment->id}",
                    reference: $payment,
                    reason: $reason,
                ));
            }

            if ($amount < $credit->amount) {
                $this->alertStaff($payment, $account, spent: $credit->amount - $amount, reason: $reason);
            }
        });
    }

    private function alertStaff(Payment $payment, Account $account, int $spent, string $reason): void
    {
        $this->securityAlertService->createOrGroup(new SecurityAlertData(
            eventId: (string) Str::uuid(),
            type: 'currency.reversed_payment_spent',
            detector: 'currency-payment-reversal',
            severity: SecurityAlertSeverity::HIGH,
            occurredAt: now()->toImmutable()->utc(),
            playerUuid: null,
            playerName: null,
            title: 'In-game currency was spent before its payment was returned',
            description: "{$reason}, but the buyer had already spent some of the currency. Decide whether to revoke what they bought on the Purchases page.",
            deduplicationKey: "currency.reversed_payment_spent:{$payment->id}",
            evidence: [
                'payment_id' => $payment->id,
                'account_id' => $account->id,
                'missing_currency' => $spent,
            ],
        ));
    }
}
