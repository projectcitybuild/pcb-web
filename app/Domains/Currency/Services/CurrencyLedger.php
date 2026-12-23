<?php

namespace App\Domains\Currency\Services;

use App\Domains\Currency\Data\CurrencyEntry;
use App\Domains\Currency\Exceptions\CurrencyEntryConflictException;
use App\Domains\Currency\Exceptions\InsufficientCurrencyException;
use App\Domains\Currency\UseCases\CreditCurrency;
use App\Domains\Currency\UseCases\DebitCurrency;
use App\Models\Account;
use App\Models\CurrencyTransaction;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Records a transaction and updates the account's balance together. Nothing else may write either of them.
 *
 * @internal Use CreditCurrency or DebitCurrency
 *
 * @see CreditCurrency
 * @see DebitCurrency
 */
final class CurrencyLedger
{
    /**
     * @param  int  $amount  Positive if received, negative if spent
     */
    public function record(Account $account, int $amount, CurrencyEntry $entry): CurrencyTransaction
    {
        if ($entry->player !== null && $entry->player->account_id !== $account->id) {
            throw new InvalidArgumentException('The player must be linked to the account');
        }

        return DB::transaction(function () use ($account, $amount, $entry): CurrencyTransaction {
            // Serialises changes per account, so that concurrent changes cannot start from the same balance.
            // Must run before any non-locking read in this transaction (see MySQL REPEATABLE READ).
            $lockedAccount = Account::whereKey($account->id)->lockForUpdate()->firstOrFail();

            $existing = CurrencyTransaction::where('idempotency_key', $entry->idempotencyKey)->first();
            if ($existing !== null) {
                if (
                    $existing->account_id !== $account->id
                    || $existing->amount !== $amount
                    // @phpstan-ignore notIdentical.alwaysFalse (staff is the only source so far)
                    || $existing->source !== $entry->source
                ) {
                    throw new CurrencyEntryConflictException($entry->idempotencyKey);
                }

                return $existing;
            }

            $balance = $lockedAccount->currency_balance + $amount;
            if ($balance < 0) {
                throw new InsufficientCurrencyException(
                    balance: $lockedAccount->currency_balance,
                    required: abs($amount),
                );
            }

            $transaction = CurrencyTransaction::create([
                'account_id' => $account->id,
                'amount' => $amount,
                'balance_after' => $balance,
                'source' => $entry->source,
                'idempotency_key' => $entry->idempotencyKey,
                'reference_type' => $entry->reference?->getMorphClass(),
                'reference_id' => $entry->reference?->getKey(),
                'player_id' => $entry->player?->id,
                'actor_account_id' => $entry->actor?->id,
                'reason' => $entry->reason,
            ]);
            Account::whereKey($account->id)->update(['currency_balance' => $balance]);

            return $transaction;
        });
    }
}
