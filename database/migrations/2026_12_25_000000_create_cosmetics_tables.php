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
        Schema::create('cosmetics', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique()->comment('The slot and the key in the slot, e.g. trail.flame');
            $table->unsignedInteger('sort_order');
            $table->timestamp('retired_at')->nullable()->comment('When it could no longer be sold. Owners keep it');
            $table->timestamps();
        });

        Schema::create('cosmetic_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cosmetic_id')->constrained('cosmetics');
            $table->unsignedInteger('number');
            $table->string('name', 50);
            $table->unsignedSmallInteger('schema_version')->comment('Which version of the settings this has');
            $table->json('settings');
            $table->foreignId('author_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->timestamp('published_at')->nullable()->comment('Players see the highest published number');
            $table->timestamps();
            $table->unique(['cosmetic_id', 'number']);
        });

        Schema::create('perk_cosmetics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perk_id')->constrained('perks')->cascadeOnDelete();
            $table->foreignId('cosmetic_id')->constrained('cosmetics');
            $table->unique(['perk_id', 'cosmetic_id']);
        });

        Schema::create('minecraft_player_loadouts', function (Blueprint $table) {
            $table->foreignId('player_id')->primary()->constrained('minecraft_players')->cascadeOnDelete();
            $table->json('cosmetic_ids')->comment('What the player chose to wear, including cosmetics they no longer own');
            $table->timestamp('changed_at', precision: 3)->comment('When the player made the change in-game');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('minecraft_player_loadouts');
        Schema::dropIfExists('perk_cosmetics');
        Schema::dropIfExists('cosmetic_revisions');
        Schema::dropIfExists('cosmetics');
    }
};
