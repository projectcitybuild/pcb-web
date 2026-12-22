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
 * Gives a display name to a world that is otherwise only known by its UUID on the Minecraft server.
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

    public function getActivitySubjectLink(): ?string
    {
        return route(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_EDIT, $this);
    }

    public function getActivitySubjectName(): ?string
    {
        return $this->name;
    }
}
