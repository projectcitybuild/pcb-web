<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PERMISSION_NAMES = [
        'web.review.staff_apps.view',
        'web.review.staff_apps.decide',
    ];

    /**
     * Adds the staff application review permission nodes to existing databases, which are
     * otherwise only populated by RoleSeeder. No role is granted them automatically.
     */
    public function up(): void
    {
        $existing = DB::table('permissions')
            ->whereIn('name', self::PERMISSION_NAMES)
            ->pluck('name')
            ->all();

        foreach (array_diff(self::PERMISSION_NAMES, $existing) as $name) {
            DB::table('permissions')->insert(['name' => $name]);
        }
    }

    /**
     * Removes the staff application review permission nodes and any grants of them.
     */
    public function down(): void
    {
        $permissionIds = DB::table('permissions')
            ->whereIn('name', self::PERMISSION_NAMES)
            ->pluck('id');

        DB::table('roles_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }
};
