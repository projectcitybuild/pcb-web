<?php

namespace App\Models;

use App\Core\Utilities\Traits\HasStaticTable;
use App\Domains\AccountDeletion\Data\DeletionRiskLevel;
use Database\Factories\AccountDeletionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tracks an account from the deletion request until the last trace of it (an email hash) expires.
 */
final class AccountDeletion extends Model
{
    /** @use HasFactory<AccountDeletionFactory> */
    use HasFactory;
    use HasStaticTable;

    protected $table = 'account_deletions';
    protected $fillable = [
        'account_id',
        'requested_by_account_id',
        'risk_level',
        'risk_score',
        'risk_reasons',
        'player_ids',
        'archive',
        'email_hash',
        'scrub_due_at',
        'scrubbed_at',
        'archive_expires_at',
        'hash_expires_at',
    ];
    protected $hidden = ['archive', 'email_hash'];
    protected $casts = [
        'risk_level' => DeletionRiskLevel::class,
        'risk_score' => 'integer',
        'risk_reasons' => 'array',
        'player_ids' => 'array',
        'archive' => 'encrypted:array',
        'scrub_due_at' => 'datetime',
        'scrubbed_at' => 'datetime',
        'archive_expires_at' => 'datetime',
        'hash_expires_at' => 'datetime',
    ];

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    /**
     * Staff can cancel until the scrub is due.
     */
    public function isCancellable(): bool
    {
        return $this->scrubbed_at === null && $this->scrub_due_at->isFuture();
    }
}
