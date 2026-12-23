<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('minecraft_player_teleports', function (Blueprint $table) {
            $table->uuid('id')->primary()->comment('Made by the Minecraft server, so that a retry is not recorded twice');
            $table->foreignId('player_id')->constrained('minecraft_players')->cascadeOnDelete();
            $table->foreignId('server_id')->constrained('minecraft_servers')->cascadeOnDelete();

            $table->string('from_world_uuid', 36);
            $table->string('from_world_name')->comment('Name of the world at the time of the teleport');
            $table->double('from_x');
            $table->double('from_y');
            $table->double('from_z');
            $table->double('from_pitch');
            $table->double('from_yaw');
            $table->string('to_world_uuid', 36);
            $table->string('to_world_name')->comment('Name of the world at the time of the teleport');
            $table->double('to_x');
            $table->double('to_y');
            $table->double('to_z');
            $table->double('to_pitch');
            $table->double('to_yaw');
            $table->timestamp('teleported_at', precision: 3);

            $table->index(['player_id', 'server_id', 'teleported_at'], 'minecraft_player_teleports_history_index');
            $table->index('teleported_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('minecraft_player_teleports');
    }
};
