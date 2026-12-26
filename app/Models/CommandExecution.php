<?php

namespace App\Models;

use App\Core\Utilities\Traits\HasStaticTable;
use App\Domains\MinecraftCommands\Data\CommandActorType;
use App\Domains\MinecraftCommands\Data\CommandExecutionOutcome;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class CommandExecution extends Model
{
    use HasStaticTable;
    use HasUuids;
    use MassPrunable;

    public const RETENTION_YEARS = 1;

    protected $table = 'minecraft_command_executions';
    protected $fillable = [
        'id',
        'player_id',
        'elevation_id',
        'world_id',
        'actor_type',
        'command_root',
        'command_input',
        'x',
        'y',
        'z',
        'pitch',
        'yaw',
        'was_op',
        'outcome',
        'created_at',
    ];
    protected $casts = [
        'actor_type' => CommandActorType::class,
        'x' => 'float',
        'y' => 'float',
        'z' => 'float',
        'pitch' => 'float',
        'yaw' => 'float',
        'was_op' => 'boolean',
        'outcome' => CommandExecutionOutcome::class,
        'created_at' => 'datetime',
    ];
    public $timestamps = false;

    /**
     * Commands from before this moment are deleted. Only whole UTC days are deleted, so that a day in a chart never
     * shows just a part of its commands.
     */
    public static function keptSince(): CarbonImmutable
    {
        return CarbonImmutable::today('UTC')->subYears(self::RETENTION_YEARS);
    }

    /** @return Builder<self> */
    public function prunable(): Builder
    {
        return self::query()->where('created_at', '<', self::keptSince());
    }

    /** @return BelongsTo<PlayerOpElevation, $this> */
    public function elevation(): BelongsTo
    {
        return $this->belongsTo(PlayerOpElevation::class, 'elevation_id');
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
    public function world(): BelongsTo
    {
        return $this->belongsTo(
            related: MinecraftWorld::class,
            foreignKey: 'world_id',
        );
    }
}
