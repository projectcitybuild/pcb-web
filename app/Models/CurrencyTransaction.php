<?php

namespace App\Models;

use App\Domains\Currency\Data\CurrencySource;
use App\Domains\Currency\UseCases\CreditCurrency;
use App\Domains\Currency\UseCases\DebitCurrency;
use Database\Factories\CurrencyTransactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * A permanent record of in-game currency that an account received or spent. Correct a mistake by recording an
 * opposite transaction.
 *
 * @see CreditCurrency
 * @see DebitCurrency
 */
final class CurrencyTransaction extends Model
{
    /** @use HasFactory<CurrencyTransactionFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $table = 'currency_transactions';
    protected $fillable = [
        'account_id',
        'amount',
        'balance_after',
        'source',
        'idempotency_key',
        'reference_type',
        'reference_id',
        'player_id',
        'actor_account_id',
        'reason',
    ];
    protected $casts = [
        'amount' => 'integer',
        'balance_after' => 'integer',
        'source' => CurrencySource::class,
        'created_at' => 'datetime',
    ];

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** @return BelongsTo<MinecraftPlayer, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(MinecraftPlayer::class, 'player_id');
    }

    /** @return BelongsTo<Account, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'actor_account_id');
    }

    /** @return MorphTo<Model, $this> */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw new LogicException('Currency transactions cannot be changed.');
        });

        self::deleting(static function (): never {
            throw new LogicException('Currency transactions cannot be deleted.');
        });
    }
}
