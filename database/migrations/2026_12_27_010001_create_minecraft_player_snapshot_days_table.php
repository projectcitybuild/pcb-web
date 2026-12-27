<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A day on which no totals changed has no snapshots, so the snapshot tables cannot tell whether it was handled.
     */
    public function up(): void
    {
        Schema::create('minecraft_player_snapshot_days', function (Blueprint $table) {
            $table->date('date')->primary()->comment('A UTC day whose snapshots are complete');
        });

        DB::table('minecraft_player_snapshot_days')->insertUsing(
            ['date'],
            DB::table('minecraft_player_stat_snapshots')->select('date')
                ->union(DB::table('minecraft_player_world_time_snapshots')->select('date')),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('minecraft_player_snapshot_days');
    }
};
