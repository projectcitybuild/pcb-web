<?php

namespace App\Domains\Currency\Data;

final readonly class BalanceMismatch
{
    public function __construct(
        public int $accountId,
        public int $balance,
        public int $ledgerTotal,
    ) {}
}
