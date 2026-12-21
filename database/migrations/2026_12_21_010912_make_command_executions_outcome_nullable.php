<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Servers may report a command execution without an outcome, which was stored as an empty string because the
     * column was NOT NULL and rows are written with INSERT IGNORE. Empty strings are not a valid outcome and made the
     * row unreadable, so they become NULL.
     */
    public function up(): void
    {
        Schema::table('command_executions', function (Blueprint $table) {
            $table->string('outcome', 32)->nullable()->change();
        });

        DB::table('command_executions')->where('outcome', '')->update(['outcome' => null]);
    }

    /**
     * Restores NOT NULL, storing missing outcomes as empty strings as before.
     */
    public function down(): void
    {
        DB::table('command_executions')->whereNull('outcome')->update(['outcome' => '']);

        Schema::table('command_executions', function (Blueprint $table) {
            $table->string('outcome', 32)->nullable(false)->change();
        });
    }
};
