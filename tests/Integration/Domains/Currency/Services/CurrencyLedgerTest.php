<?php

use App\Domains\Currency\Data\CurrencyEntry;
use App\Domains\Currency\Data\CurrencySource;
use App\Domains\Currency\Exceptions\CurrencyEntryConflictException;
use App\Domains\Currency\Exceptions\InsufficientCurrencyException;
use App\Domains\Currency\UseCases\CreditCurrency;
use App\Domains\Currency\UseCases\DebitCurrency;
use App\Models\Account;
use App\Models\CurrencyTransaction;
use App\Models\MinecraftPlayer;
use App\Models\Perk;

beforeEach(function () {
    $this->account = Account::factory()->create();
    $this->staff = Account::factory()->create();
    $this->entry = fn (string $key, mixed ...$details): CurrencyEntry => new CurrencyEntry(...[
        'source' => CurrencySource::STAFF,
        'idempotencyKey' => $key,
        'actor' => $this->staff,
        'reason' => 'Event prize',
        ...$details,
    ]);
    $this->credit = fn (int $amount, CurrencyEntry $entry): CurrencyTransaction => app(CreditCurrency::class)->execute($this->account, $amount, $entry);
    $this->debit = fn (int $amount, CurrencyEntry $entry): CurrencyTransaction => app(DebitCurrency::class)->execute($this->account, $amount, $entry);
});

it('records where currency came from', function () {
    $player = MinecraftPlayer::factory()->for($this->account)->create();
    $perk = Perk::factory()->create();

    ($this->credit)(50, ($this->entry)('prize:1', reference: $perk, player: $player));

    $transaction = $this->account->currencyTransactions()->sole();
    expect($transaction->amount)->toBe(50)
        ->and($transaction->balance_after)->toBe(50)
        ->and($transaction->source)->toBe(CurrencySource::STAFF)
        ->and($transaction->reference->is($perk))->toBeTrue()
        ->and($transaction->player->is($player))->toBeTrue()
        ->and($transaction->actor->is($this->staff))->toBeTrue()
        ->and($transaction->reason)->toBe('Event prize')
        ->and($transaction->created_at)->not->toBeNull()
        ->and($this->account->refresh()->currency_balance)->toBe(50);
});

it('keeps a running balance, down to zero', function () {
    ($this->credit)(50, ($this->entry)('prize:1'));
    ($this->credit)(30, ($this->entry)('prize:2'));
    ($this->debit)(80, ($this->entry)('correction:1'));

    expect($this->account->currencyTransactions()->orderBy('id')->get(['amount', 'balance_after'])->toArray())->toBe([
        ['amount' => 50, 'balance_after' => 50],
        ['amount' => 30, 'balance_after' => 80],
        ['amount' => -80, 'balance_after' => 0],
    ])->and($this->account->refresh()->currency_balance)->toBe(0);
});

it('refuses to spend more than the balance', function () {
    ($this->credit)(50, ($this->entry)('prize:1'));

    expect(fn () => ($this->debit)(51, ($this->entry)('correction:1')))->toThrow(InsufficientCurrencyException::class)
        ->and($this->account->currencyTransactions()->count())->toBe(1)
        ->and($this->account->refresh()->currency_balance)->toBe(50);
});

it('records a repeated event once, even if the balance has since been spent', function () {
    ($this->credit)(50, ($this->entry)('prize:1'));
    $debit = ($this->debit)(50, ($this->entry)('correction:1'));

    $repeatedCredit = ($this->credit)(50, ($this->entry)('prize:1'));
    $repeatedDebit = ($this->debit)(50, ($this->entry)('correction:1'));

    expect($repeatedCredit->balance_after)->toBe(50)
        ->and($repeatedDebit->is($debit))->toBeTrue()
        ->and($this->account->currencyTransactions()->count())->toBe(2)
        ->and($this->account->refresh()->currency_balance)->toBe(0);
});

it('refuses to reuse an idempotency key for something else', function (Closure $reuse) {
    ($this->credit)(50, ($this->entry)('prize:1'));

    expect(fn () => $reuse->call($this))->toThrow(CurrencyEntryConflictException::class)
        ->and(CurrencyTransaction::count())->toBe(1);
})->with([
    'another amount' => [fn () => ($this->credit)(60, ($this->entry)('prize:1'))],
    'another account' => [fn () => app(CreditCurrency::class)->execute($this->staff, 50, ($this->entry)('prize:1'))],
]);

it('refuses an amount below 1', function (string $useCase, int $amount) {
    expect(fn () => app($useCase)->execute($this->account, $amount, ($this->entry)('prize:1')))
        ->toThrow(InvalidArgumentException::class, 'Amount must be at least 1');
})->with([CreditCurrency::class, DebitCurrency::class])->with([0, -5]);

it('refuses a player of another account', function () {
    $player = MinecraftPlayer::factory()->for($this->staff)->create();

    expect(fn () => ($this->credit)(50, ($this->entry)('prize:1', player: $player)))
        ->toThrow(InvalidArgumentException::class, 'The player must be linked to the account');
});

it('requires staff changes to say who made them and why', function (array $missing) {
    expect(fn () => ($this->entry)('prize:1', ...$missing))->toThrow(InvalidArgumentException::class);
})->with([
    'no actor' => [['actor' => null]],
    'no reason' => [['reason' => ' ']],
]);

it('does not let a transaction be changed or deleted', function (Closure $change) {
    $transaction = CurrencyTransaction::factory()->create();

    expect(fn () => $change($transaction))->toThrow(LogicException::class)
        ->and($transaction->fresh()->amount)->toBe(100);
})->with([
    'changed' => [fn (CurrencyTransaction $it) => $it->update(['amount' => 500])],
    'deleted' => [fn (CurrencyTransaction $it) => $it->delete()],
]);
