<?php

namespace App\Domains\Perks\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * The account was granted a perk, a grant of it was revoked, or a perk that it has now grants something else.
 */
final class AccountPerksChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly int $accountId,
    ) {}
}
