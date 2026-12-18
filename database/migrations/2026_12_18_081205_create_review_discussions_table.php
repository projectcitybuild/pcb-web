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
        Schema::create('review_discussions', function (Blueprint $table) {
            $table->id();
            $table->string('discussable_type');
            $table->unsignedBigInteger('discussable_id');
            $table->string('purpose')->default('review');
            $table->string('provider')->default('discord');
            $table->string('external_guild_id')->nullable();
            $table->string('external_channel_id')->nullable();
            $table->string('external_thread_id')->nullable();
            $table->string('external_starter_message_id')->nullable();
            $table->string('status');
            $table->dateTime('last_message_at', 6)->nullable();
            $table->dateTime('last_synced_at', 6)->nullable();
            $table->timestamps(6);

            $table->unique(['discussable_type', 'discussable_id', 'purpose'], 'review_discussions_subject_purpose_unique');
            $table->unique(['provider', 'external_thread_id'], 'review_discussions_provider_thread_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('review_discussions');
    }
};
