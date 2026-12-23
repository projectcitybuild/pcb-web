<?php

namespace App\Models;

use App\Core\Utilities\Traits\HasStaticTable;
use Database\Factories\AccountBlockFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AccountBlock extends Model
{
    /** @use HasFactory<AccountBlockFactory> */
    use HasFactory;
    use HasStaticTable;

    protected $table = 'account_blocks';
    protected $fillable = [
        'blocker_account_id',
        'blocked_account_id',
    ];

    /** @return BelongsTo<Account, $this> */
    public function blocker(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'blocker_account_id');
    }

    /** @return BelongsTo<Account, $this> */
    public function blocked(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'blocked_account_id');
    }
}
