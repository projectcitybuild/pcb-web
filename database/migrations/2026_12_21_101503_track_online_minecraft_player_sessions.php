<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A session is now opened when a player joins a server and closed when they leave, so that the site knows who is
     * online. An open session has no end time or length yet, and servers report their online players to keep
     * last_seen_at fresh.
     */
    public function up(): void
    {
        Schema::table('minecraft_player_sessions', function (Blueprint $table) {
            $table->foreignId('server_id')
                ->nullable()
                ->after('player_id')
                ->constrained('servers')
                ->nullOnDelete();
            $table->integer('seconds')->nullable()->change();
            $table->dateTime('ends_at')->nullable()->change();
            $table->dateTime('last_seen_at')->nullable()->after('ends_at');

            $table->index(['server_id', 'ends_at']);
            $table->index(['ends_at', 'last_seen_at']);
        });
    }

    /**
     * Open sessions cannot be stored without an end time, so they are removed.
     */
    public function down(): void
    {
        DB::table('minecraft_player_sessions')->whereNull('ends_at')->delete();

        Schema::table('minecraft_player_sessions', function (Blueprint $table) {
            $table->dropIndex(['ends_at', 'last_seen_at']);
            $table->dropIndex(['server_id', 'ends_at']);
            $table->dropConstrainedForeignId('server_id');
            $table->dropColumn('last_seen_at');
            $table->integer('seconds')->nullable(false)->change();
            $table->dateTime('ends_at')->nullable(false)->change();
        });
    }
};
