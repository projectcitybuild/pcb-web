<?php

namespace App\Domains\Permissions\UseCases;

use App\Core\Domains\Auditing\AuditEventRecorder;
use App\Models\Role;
use App\Models\RoleWebPermission;
use Illuminate\Support\Facades\DB;

final class UpdateRolePermissions
{
    public function __construct(
        private readonly AuditEventRecorder $auditEventRecorder,
    ) {}

    /**
     * Replaces the web permissions that the role grants.
     *
     * @param  list<string>  $permissions
     */
    public function execute(Role $role, array $permissions): void
    {
        DB::transaction(function () use ($role, $permissions): void {
            // Serialises updates of the same role. Must run before any non-locking read in this transaction
            // (see MySQL REPEATABLE READ).
            Role::whereKey($role->id)->lockForUpdate()->firstOrFail();

            $current = $role->permissions()->orderBy('permission')->pluck('permission')->all();
            $removed = array_values(array_diff($current, $permissions));
            $added = array_values(array_diff($permissions, $current));

            if ($removed === [] && $added === []) {
                return;
            }

            $role->permissions()->whereIn('permission', $removed)->delete();
            RoleWebPermission::insert(array_map(
                fn (string $permission): array => ['role_id' => $role->id, 'permission' => $permission],
                $added,
            ));

            $this->auditEventRecorder->record(
                subject: $role,
                event: 'sync',
                oldValues: ['permission_names' => $removed],
                newValues: ['permission_names' => $added],
            );
        });
    }
}
