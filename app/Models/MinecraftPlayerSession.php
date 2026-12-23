<?php

namespace App\Models;

use App\Core\Utilities\Traits\HasStaticTable;
use App\Domains\MinecraftPlayers\Services\MinecraftPlayerPresence;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class MinecraftPlayerSession extends Model
{
    use HasFactory;
    use HasStaticTable;

    protected $table = 'minecraft_player_sessions';
    protected $fillable = [
        'player_id',
        'server_id',
        'seconds',
        'starts_at',
        'ends_at',
        'last_seen_at',
    ];
    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];
    public $timestamps = false;

    /** @return BelongsTo<MinecraftPlayer, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(
            related: MinecraftPlayer::class,
            foreignKey: 'player_id',
        );
    }

    /** @return BelongsTo<Server, $this> */
    public function server(): BelongsTo
    {
        return $this->belongsTo(
            related: Server::class,
            foreignKey: 'server_id',
        );
    }

    /**
     * Sessions that have not ended, and whose server recently reported the player as online.
     */
    public function scopeOnline(Builder $query): void
    {
        $query->whereNull($this->qualifyColumn('ends_at'))
            ->where($this->qualifyColumn('last_seen_at'), '>=', now()->subSeconds(MinecraftPlayerPresence::ONLINE_TIMEOUT_SECONDS));
    }
}
