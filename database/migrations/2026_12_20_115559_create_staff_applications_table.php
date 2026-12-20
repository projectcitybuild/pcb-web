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
        Schema::create('staff_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->string('minecraft_alias');
            $table->string('discord_username');
            $table->string('real_name');
            $table->unsignedTinyInteger('age');
            $table->string('pronouns');
            $table->json('services_used');
            $table->string('country');
            $table->string('timezone');
            $table->boolean('has_been_banned');
            $table->text('ban_explanation')->nullable();
            $table->string('recommended_by');
            $table->string('team');
            $table->text('motivation');
            $table->text('additional_information');
            $table->text('other_server_positions');
            $table->string('status');
            $table->text('denied_reason')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_applications');
    }
};
