<?php

namespace App\Models;

use App\Core\Utilities\Traits\HasStaticTable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A version of how a cosmetic looks. It can change until it's published, and is then kept as history.
 */
final class CosmeticRevision extends Model
{
    use HasStaticTable;

    protected $table = 'cosmetic_revisions';
    protected $fillable = [
        'cosmetic_id',
        'number',
        'name',
        'schema_version',
        'settings',
        'author_account_id',
        'published_at',
    ];
    protected $casts = [
        'number' => 'integer',
        'schema_version' => 'integer',
        'settings' => 'array',
        'published_at' => 'datetime',
    ];

    /** @return BelongsTo<Cosmetic, $this> */
    public function cosmetic(): BelongsTo
    {
        return $this->belongsTo(Cosmetic::class);
    }

    /** @return BelongsTo<Account, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'author_account_id');
    }
}
