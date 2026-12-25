<?php

namespace App\Models;

use App\Core\Domains\Auditing\AuditAttributes;
use App\Core\Domains\Auditing\Contracts\LinkableAuditModel;
use App\Core\Utilities\Traits\HasStaticTable;
use App\Http\Routes\RoutesWebAdmin;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * @property int $world_id
 * @property-read MinecraftWorld $world
 */
class MinecraftHome extends Model implements AuditableContract, LinkableAuditModel
{
    use Auditable;
    use HasFactory;
    use HasStaticTable;

    protected $table = 'minecraft_homes';
    protected $auditInclude = [
        'player_id',
        'name',
        'world_id',
        'x',
        'y',
        'z',
        'pitch',
        'yaw',
    ];
    protected $fillable = [
        'player_id',
        'name',
        'world_id',
        'x',
        'y',
        'z',
        'pitch',
        'yaw',
        'created_at',
        'updated_at',
    ];
    protected $casts = [
        'pitch' => 'decimal:1',
        'yaw' => 'decimal:1',
    ];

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

    public function getActivitySubjectLink(): ?string
    {
        return route(RoutesWebAdmin::MANAGE_HOMES_INDEX);
    }

    public function getActivitySubjectName(): ?string
    {
        return "Home {$this->name}";
    }

    public function auditAttributeConfig(): AuditAttributes
    {
        return AuditAttributes::build()
            ->addRelationship('player_id', MinecraftPlayer::class)
            ->addRelationship('world_id', MinecraftWorld::class)
            ->add('name', 'x', 'y', 'z', 'pitch', 'yaw');
    }
}
