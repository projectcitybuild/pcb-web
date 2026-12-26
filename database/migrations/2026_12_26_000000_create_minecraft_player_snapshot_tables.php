<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Player stats and time per world are running totals without dates. These tables keep the totals at the end of each
     * UTC day, so that later totals can be compared with them.
     *
     * A player only has a row for a day on which their totals changed. On the first day that has snapshots, a row holds
     * everything since the player joined. After that, the first row of a player means that they started from zero.
     */
    public function up(): void
    {
        Schema::create('minecraft_player_stat_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_id')->constrained('minecraft_players')->cascadeOnDelete();
            $table->date('date')->comment('The UTC day that ended with these totals');
            $table->unsignedInteger('play_time');
            $table->unsignedInteger('afk_time');
            $table->unsignedInteger('sessions');
            $table->unsignedInteger('blocks_placed');
            $table->unsignedInteger('blocks_destroyed');
            $table->unsignedInteger('blocks_travelled');
            $table->unsignedInteger('deaths');
            $table->unsignedInteger('mob_kills');
            $table->unsignedInteger('player_kills');

            $table->unique(['player_id', 'date']);
            $table->index('date');
        });

        Schema::create('minecraft_player_world_time_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_id')->constrained('minecraft_players')->cascadeOnDelete();
            $table->foreignId('world_id')->constrained('minecraft_worlds')->cascadeOnDelete();
            $table->date('date')->comment('The UTC day that ended with these totals');
            $table->unsignedInteger('creative_time');
            $table->unsignedInteger('survival_time');
            $table->unsignedInteger('adventure_time');
            $table->unsignedInteger('spectator_time');

            $table->unique(['player_id', 'world_id', 'date'], 'minecraft_player_world_time_snapshots_unique');
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minecraft_player_world_time_snapshots');
        Schema::dropIfExists('minecraft_player_stat_snapshots');
    }
};
