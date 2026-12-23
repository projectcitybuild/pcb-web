<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stores web permissions directly against roles, instead of through a table that had to repeat every enum case.
     *
     * Every assignment is copied, including names that no enum case uses. The old tables are kept unused, so that
     * custom permissions can be reviewed before they are dropped. Their role foreign key is removed, because it would
     * block deleting a role that still has rows there.
     */
    public function up(): void
    {
        Schema::create('role_web_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->string('permission', 191);
            $table->unique(['role_id', 'permission']);
        });

        DB::table('role_web_permissions')->insertOrIgnoreUsing(
            ['role_id', 'permission'],
            DB::table('roles_permissions')
                ->join('permissions', 'permissions.id', '=', 'roles_permissions.permission_id')
                ->select('roles_permissions.role_id', DB::raw('LOWER(permissions.name)'))
                ->distinct(),
        );

        Schema::table('roles_permissions', function (Blueprint $table) {
            $table->dropForeign('roles_permissions_role_id_foreign');
        });
    }

    /**
     * Restores the old tables as the source of web permissions. Assignments made since are not copied back.
     */
    public function down(): void
    {
        DB::table('roles_permissions')
            ->whereNotIn('role_id', DB::table('roles')->select('id'))
            ->delete();

        Schema::table('roles_permissions', function (Blueprint $table) {
            $table->foreign('role_id', 'roles_permissions_role_id_foreign')->references('id')->on('roles');
        });

        Schema::dropIfExists('role_web_permissions');
    }
};
