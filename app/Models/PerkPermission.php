<?php

namespace App\Models;

use App\Core\Utilities\Traits\HasStaticTable;
use App\Domains\Perks\Exceptions\PermissionNodeNotAllowedException;
use App\Domains\Perks\PerkPermissionAllowlist;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A Minecraft permission node granted by a perk. Unrelated to web permissions, which only come from roles.
 */
final class PerkPermission extends Model
{
    use HasStaticTable;

    protected $table = 'perk_permissions';
    protected $fillable = [
        'perk_id',
        'node',
    ];
    public $timestamps = false;

    protected static function booted(): void
    {
        self::saving(function (PerkPermission $permission): void {
            throw_unless(
                PerkPermissionAllowlist::allows($permission->node),
                new PermissionNodeNotAllowedException($permission->node),
            );
        });
    }

    /** @return BelongsTo<Perk, $this> */
    public function perk(): BelongsTo
    {
        return $this->belongsTo(Perk::class);
    }
}
