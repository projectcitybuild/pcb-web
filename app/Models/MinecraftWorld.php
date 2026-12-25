<?php

namespace App\Models;

use App\Core\Domains\Auditing\Contracts\LinkableAuditModel;
use App\Core\Utilities\Traits\HasStaticTable;
use App\Http\Routes\RoutesWebAdmin;
use Database\Factories\MinecraftWorldFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * A world on the Minecraft server, which knows it by its UUID. It has a placeholder name until staff name it.
 */
class MinecraftWorld extends Model implements AuditableContract, LinkableAuditModel
{
    use Auditable;

    /** @use HasFactory<MinecraftWorldFactory> */
    use HasFactory;
    use HasStaticTable;

    protected $table = 'minecraft_worlds';
    protected $auditInclude = [
        'name',
        'uuid',
    ];
    protected $fillable = [
        'name',
        'uuid',
    ];

    public static function placeholderName(string $uuid): string
    {
        return 'Unnamed world '.strtolower($uuid);
    }

    public function hasPlaceholderName(): bool
    {
        return $this->name === self::placeholderName($this->uuid);
    }

    /**
     * A placeholder name follows a corrected UUID, so that the old UUID's placeholder stays free.
     */
    protected static function booted(): void
    {
        self::updating(function (self $world): void {
            if ($world->isDirty('uuid') && $world->name === self::placeholderName($world->getOriginal('uuid'))) {
                $world->name = self::placeholderName($world->uuid);
            }
        });
    }

    public function isReferenced(): bool
    {
        return MinecraftHome::query()->where('world_id', $this->id)->exists()
            || MinecraftWarp::query()->where('world_id', $this->id)->exists()
            || MinecraftPlayerWorldTime::query()->where('world_id', $this->id)->exists()
            || CommandExecution::query()->where('world_id', $this->id)->exists()
            || MinecraftPlayer::query()->where('last_location_world_id', $this->id)->exists()
            || MinecraftPlayerTeleport::query()
                ->where('from_world_id', $this->id)
                ->orWhere('to_world_id', $this->id)
                ->exists();
    }

    public function getActivitySubjectLink(): ?string
    {
        return route(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_EDIT, $this);
    }

    public function getActivitySubjectName(): ?string
    {
        return $this->name;
    }
}
