<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Command usage is analyzed by date range across all commands, which none of the existing indexes start with.
     */
    public function up(): void
    {
        Schema::table('minecraft_command_executions', function (Blueprint $table) {
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('minecraft_command_executions', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
        });
    }
};
