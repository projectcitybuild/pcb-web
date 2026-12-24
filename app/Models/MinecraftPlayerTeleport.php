<?php

namespace App\Models;

use App\Core\Utilities\Traits\HasStaticTable;
use Database\Factories\MinecraftPlayerTeleportFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

final class MinecraftPlayerTeleport extends Model
{
    /** @use HasFactory<MinecraftPlayerTeleportFactory> */
    use HasFactory;
    use HasStaticTable;
    use HasUuids;
    use MassPrunable;

    public const RETENTION_MONTHS = 6;

    /** Each server has its own limit, because a player only sees the history of the server they are on. */
    public const MAX_PER_PLAYER_ON_SERVER = 100;

    protected $table = 'minecraft_player_teleports';
    protected $fillable = [
        'id',
        'player_id',
        'server_id',
        'from_world_id',
        'from_world_name',
        'from_x',
        'from_y',
        'from_z',
        'from_pitch',
        'from_yaw',
        'to_world_id',
        'to_world_name',
        'to_x',
        'to_y',
        'to_z',
        'to_pitch',
        'to_yaw',
        'teleported_at',
    ];
    protected $casts = [
        'from_x' => 'float',
        'from_y' => 'float',
        'from_z' => 'float',
        'from_pitch' => 'float',
        'from_yaw' => 'float',
        'to_x' => 'float',
        'to_y' => 'float',
        'to_z' => 'float',
        'to_pitch' => 'float',
        'to_yaw' => 'float',
        'teleported_at' => 'datetime',
    ];

    /**
     * A player can teleport more than once in a second, so the order depends on the milliseconds.
     */
    protected $dateFormat = 'Y-m-d H:i:s.v';

    public $timestamps = false;

    /** @return Builder<self> */
    public function prunable(): Builder
    {
        $ranked = self::query()
            ->select('id')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY player_id, server_id ORDER BY teleported_at DESC, id DESC) AS recent_rank');

        return self::query()
            ->where('teleported_at', '<=', now()->subMonths(self::RETENTION_MONTHS))
            ->orWhereIn('id', DB::query()
                ->fromSub($ranked, 'ranked_teleports')
                ->select('id')
                ->where('recent_rank', '>', self::MAX_PER_PLAYER_ON_SERVER));
    }

    /** @return BelongsTo<MinecraftPlayer, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(
            related: MinecraftPlayer::class,
            foreignKey: 'player_id',
        );
    }

    /** @return BelongsTo<MinecraftWorld, $this> */
    public function fromWorld(): BelongsTo
    {
        return $this->belongsTo(
            related: MinecraftWorld::class,
            foreignKey: 'from_world_id',
        );
    }

    /** @return BelongsTo<MinecraftWorld, $this> */
    public function toWorld(): BelongsTo
    {
        return $this->belongsTo(
            related: MinecraftWorld::class,
            foreignKey: 'to_world_id',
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
}
