<?php

namespace App\Console\Commands;

use App\Domains\Currency\Data\BalanceMismatch;
use App\Domains\Currency\UseCases\CheckCurrencyBalances;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('currency:check')]
#[Description('Report in-game currency balances that do not match their transactions')]
final class CheckCurrencyBalancesCommand extends Command
{
    public function handle(CheckCurrencyBalances $checkCurrencyBalances): int
    {
        $mismatches = $checkCurrencyBalances->execute();

        if ($mismatches->isEmpty()) {
            $this->info('Every balance matches its transactions.');

            return self::SUCCESS;
        }

        $this->table(['Account', 'Balance', 'Transactions total'], $mismatches
            ->map(fn (BalanceMismatch $it): array => [$it->accountId, $it->balance, $it->ledgerTotal])
            ->all());

        return self::SUCCESS;
    }
}
