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
        Schema::create('review_discussion_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_discussion_id')->constrained('review_discussions')->restrictOnDelete();
            $table->string('external_message_id')->unique();
            $table->string('discord_author_id');
            $table->foreignId('author_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->string('author_username');
            $table->string('author_display_name')->nullable();
            $table->string('author_avatar_url', 512)->nullable();
            $table->boolean('author_is_bot')->default(false);
            $table->text('content')->nullable();
            $table->json('attachments')->nullable();
            $table->json('embeds')->nullable();
            $table->dateTime('discord_created_at', 6);
            $table->dateTime('discord_edited_at', 6)->nullable();
            $table->dateTime('discord_deleted_at', 6)->nullable();
            $table->timestamps(6);

            $table->index(['review_discussion_id', 'discord_created_at'], 'review_discussion_messages_discussion_created_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('review_discussion_messages');
    }
};
