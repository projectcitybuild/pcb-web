<?php

namespace App\Domains\Currency\UseCases;

use App\Domains\Currency\Data\CurrencyEntry;
use App\Domains\Currency\Services\CurrencyLedger;
use App\Models\Account;
use App\Models\CurrencyTransaction;
use InvalidArgumentException;

final class CreditCurrency
{
    public function __construct(
        private readonly CurrencyLedger $ledger,
    ) {}

    /**
     * Gives currency to the account. Repeating the call with the same idempotency key returns the existing transaction.
     */
    public function execute(Account $account, int $amount, CurrencyEntry $entry): CurrencyTransaction
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be at least 1');
        }

        return $this->ledger->record($account, $amount, $entry);
    }
}
