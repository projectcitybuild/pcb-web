<?php

namespace App\Models;

use App\Core\Utilities\Traits\HasStaticTable;
use Database\Factories\CosmeticFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Something players can wear in-game. How it looks is in its revisions.
 *
 * It's a draft until a revision is published. A retired cosmetic can't be sold any more, but keeps working for the
 * players who own it, so it must never be deleted.
 *
 * @property string $key The ID in PCBridge, such as `trail.flame`
 */
final class Cosmetic extends Model
{
    /** @use HasFactory<CosmeticFactory> */
    use HasFactory;
    use HasStaticTable;

    protected $table = 'cosmetics';
    protected $fillable = [
        'key',
        'sort_order',
        'retired_at',
    ];
    protected $casts = [
        'sort_order' => 'integer',
        'retired_at' => 'datetime',
    ];

    /**
     * Players can only see published cosmetics. A perk that has a retired one keeps it, because players own it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function grantableBy(Builder $query, Perk $perk): void
    {
        $query
            ->whereHas('publishedRevision')
            ->where(fn (Builder $query) => $query
                ->whereNull('retired_at')
                ->orWhereIn('id', $perk->cosmetics()->allRelatedIds()));
    }

    /** @return HasMany<CosmeticRevision, $this> */
    public function revisions(): HasMany
    {
        return $this->hasMany(CosmeticRevision::class);
    }

    /** @return HasOne<CosmeticRevision, $this> */
    public function latestRevision(): HasOne
    {
        return $this->hasOne(CosmeticRevision::class)->ofMany('number');
    }

    /**
     * What players see now.
     *
     * @return HasOne<CosmeticRevision, $this>
     */
    public function publishedRevision(): HasOne
    {
        return $this->hasOne(CosmeticRevision::class)->ofMany(
            ['number' => 'max'],
            fn (Builder $query) => $query->whereNotNull('published_at'),
        );
    }
}
