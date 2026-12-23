<?php

namespace App\Domains\Currency\Data;

use App\Models\Account;
use App\Models\MinecraftPlayer;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Explains where a change to a balance came from.
 */
final readonly class CurrencyEntry
{
    /**
     * @param  string  $idempotencyKey  Identifies the event behind the change, such as "vote:123". Repeating it has no effect
     * @param  Model|null  $reference  The record behind the change. Its class must be in the morph map
     * @param  MinecraftPlayer|null  $player  The account's player that caused the change
     * @param  Account|null  $actor  The staff member who made the change
     */
    public function __construct(
        public CurrencySource $source,
        public string $idempotencyKey,
        public ?Model $reference = null,
        public ?MinecraftPlayer $player = null,
        public ?Account $actor = null,
        public ?string $reason = null,
    ) {
        if (blank($idempotencyKey)) {
            throw new InvalidArgumentException('An idempotency key is required');
        }
        // @phpstan-ignore identical.alwaysTrue (staff is the only source so far)
        if ($source === CurrencySource::STAFF && ($actor === null || blank($reason))) {
            throw new InvalidArgumentException('A change made by staff must say who made it and why');
        }
    }
}
