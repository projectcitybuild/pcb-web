<?php

namespace App\Models;

use App\Core\Utilities\Traits\HasStaticTable;
use Database\Factories\AccountFriendRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AccountFriendRequest extends Model
{
    /** @use HasFactory<AccountFriendRequestFactory> */
    use HasFactory;
    use HasStaticTable;
    use Prunable;

    public const int EXPIRY_DAYS = 7;

    protected $table = 'account_friend_requests';
    protected $fillable = [
        'sender_account_id',
        'recipient_account_id',
        'expires_at',
    ];
    protected $casts = [
        'expires_at' => 'datetime',
    ];

    /** @return BelongsTo<Account, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'sender_account_id');
    }

    /** @return BelongsTo<Account, $this> */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'recipient_account_id');
    }

    public function scopePending(Builder $query): void
    {
        $query->where('expires_at', '>', now());
    }

    public function prunable(): Builder
    {
        return self::where('expires_at', '<=', now());
    }
}
