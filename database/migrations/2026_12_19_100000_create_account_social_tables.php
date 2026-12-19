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
        Schema::create('account_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blocker_account_id')->constrained('accounts')->cascadeOnDelete();
            $table->foreignId('blocked_account_id')->constrained('accounts')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['blocker_account_id', 'blocked_account_id'], 'account_blocks_pair_unique');
            $table->index('blocked_account_id');
        });

        // Friendships are stored as two mirrored rows (A -> B and B -> A) so that
        // "friends of X" is a single indexed lookup on account_id.
        Schema::create('account_friendships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->foreignId('friend_account_id')->constrained('accounts')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['account_id', 'friend_account_id'], 'account_friendships_pair_unique');
        });

        Schema::create('account_friend_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_account_id')->constrained('accounts')->cascadeOnDelete();
            $table->foreignId('recipient_account_id')->constrained('accounts')->cascadeOnDelete();
            $table->dateTime('expires_at');
            $table->timestamps();

            $table->unique(['sender_account_id', 'recipient_account_id'], 'account_friend_requests_pair_unique');
            $table->index(['recipient_account_id', 'expires_at']);
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('account_friend_requests');
        Schema::dropIfExists('account_friendships');
        Schema::dropIfExists('account_blocks');
    }
};
