<?php

namespace App\Models;

use App\Core\Utilities\Traits\HasStaticTable;
use Database\Factories\MinecraftPlayerLoadoutFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The cosmetics a player chose to wear. Players linked to the same account share what they own, but each has their
 * own loadout.
 *
 * It can include cosmetics that the account no longer owns, so that they come back if the perk is renewed.
 */
final class MinecraftPlayerLoadout extends Model
{
    /** @use HasFactory<MinecraftPlayerLoadoutFactory> */
    use HasFactory;
    use HasStaticTable;

    protected $table = 'minecraft_player_loadouts';
    protected $primaryKey = 'player_id';
    public $incrementing = false;
    protected $fillable = [
        'player_id',
        'cosmetic_ids',
        'changed_at',
    ];
    protected $casts = [
        'cosmetic_ids' => 'array',
        'changed_at' => 'immutable_datetime',
    ];

    /**
     * A player can change several things in a second, so the order depends on the milliseconds.
     */
    protected $dateFormat = 'Y-m-d H:i:s.v';

    public $timestamps = false;

    /** @return BelongsTo<MinecraftPlayer, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(
            related: MinecraftPlayer::class,
            foreignKey: 'player_id',
        );
    }
}
