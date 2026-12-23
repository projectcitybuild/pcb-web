<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every assignment was copied to role_web_permissions, so only names that no role had are lost.
     */
    public function up(): void
    {
        Schema::dropIfExists('roles_permissions');
        Schema::dropIfExists('permissions');
    }

    /**
     * Rebuilds the tables from the permissions that roles have now.
     */
    public function down(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191)->index();
        });

        Schema::create('roles_permissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('role_id')->index('roles_permissions_role_id_foreign');
            $table->foreignId('permission_id')->constrained('permissions');
        });

        DB::table('permissions')->insertUsing(
            ['name'],
            DB::table('role_web_permissions')->select('permission')->distinct(),
        );
        DB::table('roles_permissions')->insertUsing(
            ['role_id', 'permission_id'],
            DB::table('role_web_permissions')
                ->join('permissions', 'permissions.name', '=', 'role_web_permissions.permission')
                ->select('role_web_permissions.role_id', 'permissions.id'),
        );
    }
};
