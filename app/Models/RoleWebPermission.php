<?php

namespace App\Models;

use App\Core\Utilities\Traits\HasStaticTable;
use App\Domains\Permissions\UseCases\UpdateRolePermissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A web permission that a role grants to the accounts it is assigned to.
 *
 * The name is not cast to an enum, because a role can still hold a name that was removed from the code.
 *
 * @see UpdateRolePermissions
 */
final class RoleWebPermission extends Model
{
    use HasStaticTable;

    protected $table = 'role_web_permissions';
    protected $fillable = [
        'role_id',
        'permission',
    ];
    public $timestamps = false;

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}
