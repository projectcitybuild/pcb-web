# In-Game Currency

Accounts can hold in-game currency. __Every change to a balance is recorded as a transaction__, much like a bank statement, so we can always explain how an account got its balance.

This is not real money. For donations and purchases, read [Stripe payments](stripe-payments.md).

!!! note

    The ledger is ready, but nothing uses it yet. The only source defined so far is `STAFF`, for changes made by a staff member.

## How it's stored

| Where | What it holds |
|---|---|
| `accounts.currency_balance` | The current balance |
| `currency_transactions` | Every change: the amount, the balance afterwards, and the reason for it |

The balance could be worked out by adding up the transactions, but storing it makes it quick to read. The two must always agree, so they're only ever changed together.

Currency belongs to the account, not the Minecraft player. An account with several linked players has one shared balance.

## Changing a balance

Use `CreditCurrency` to give currency and `DebitCurrency` to take it:

```php-inline
$creditCurrency->execute(
    account: $account,
    amount: 100,
    entry: new CurrencyEntry(
        source: CurrencySource::STAFF,
        idempotencyKey: 'staff-grant:'.$requestId,
        actor: $staffMember,
        reason: 'Build contest prize',
    ),
);
```

The amount is always positive, including for `DebitCurrency`. If the account can't afford a debit, it throws `InsufficientCurrencyException` and nothing changes. A balance can't go below zero.

!!! warning

    Never update `currency_balance` or create a `CurrencyTransaction` yourself. The balance would no longer match its transactions.

### Idempotency keys

The idempotency key identifies the event behind the change. If the same key is used again, nothing happens and you get the original transaction back. This makes it safe to retry a job or a request.

Build the key from something that stays the same on every retry, such as `vote:123` for the vote with ID 123. A random key generated inside a job would be different each time, so a retry would pay the player twice.

Using a key again for a different account, amount or source throws `CurrencyEntryConflictException`. That always means there's a bug.

## Adding a new source

To reward votes, for example:

1. Add a case to `CurrencySource`.
2. Call `CreditCurrency` with a key based on the vote's ID.
3. Pass the vote as the `reference`, so that the transaction links back to it. The model must be in the morph map in `AppServiceProvider`.

If the source needs certain details, enforce that in `CurrencyEntry`. Staff changes already do this: they must say who made the change and why.

## Correcting a mistake

Transactions are permanent, and the model throws an exception if you try to edit or delete one. To undo a change, record the opposite one. If a player received 100 by mistake, debit 100 and say why in the `reason`.

## When balances don't match

`currency:check` runs daily and compares each balance with the total of its transactions. If any differ, staff get a [security alert](auditing-and-alerting.md#security-alerts). Run it yourself to see the affected accounts:

```shell
php artisan currency:check
```

It never fixes anything, because a mismatch means that something bypassed the ledger. Find the cause first:

1. Compare `balance_after` on the account's latest transaction with its current balance. If they differ, something changed the balance directly.
2. If they're the same, a transaction was probably changed or removed in the database. Each `balance_after` should equal the previous one plus the `amount`, so look for the row where that stops being true.

Recording another transaction won't fix a mismatch, because it moves both numbers by the same amount. Once you know which number is wrong, correct it in the database.
