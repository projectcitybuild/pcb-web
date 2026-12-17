<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PERMISSION_NAME = 'web.manage.roles.assign';

    /**
     * Adds the role-assignment permission node to existing databases, which are
     * otherwise only populated by RoleSeeder. No role is granted it automatically.
     */
    public function up(): void
    {
        $exists = DB::table('permissions')->where('name', self::PERMISSION_NAME)->exists();

        if (! $exists) {
            DB::table('permissions')->insert(['name' => self::PERMISSION_NAME]);
        }
    }

    /**
     * Removes the role-assignment permission node and any grants of it.
     */
    public function down(): void
    {
        $permissionIds = DB::table('permissions')
            ->where('name', self::PERMISSION_NAME)
            ->pluck('id');

        DB::table('roles_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }
};
