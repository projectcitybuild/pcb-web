<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Servers fetch their events now, so the web app no longer connects to them.
     */
    public function up(): void
    {
        Schema::table('minecraft_servers', function (Blueprint $table) {
            $table->dropColumn('web_port');
        });
    }

    public function down(): void
    {
        Schema::table('minecraft_servers', function (Blueprint $table) {
            $table->string('web_port')->nullable()->after('port');
        });
    }
};
