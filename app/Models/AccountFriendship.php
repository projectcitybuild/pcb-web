<?php

namespace App\Models;

use App\Core\Utilities\Traits\HasStaticTable;
use Database\Factories\AccountFriendshipFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One direction of a friendship. Every friendship is stored as two mirrored rows.
 */
final class AccountFriendship extends Model
{
    /** @use HasFactory<AccountFriendshipFactory> */
    use HasFactory;
    use HasStaticTable;

    protected $table = 'account_friendships';
    protected $fillable = [
        'account_id',
        'friend_account_id',
    ];

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    /** @return BelongsTo<Account, $this> */
    public function friend(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'friend_account_id');
    }
}
