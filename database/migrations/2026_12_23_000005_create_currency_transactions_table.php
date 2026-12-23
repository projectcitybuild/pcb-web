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
        Schema::create('currency_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts');
            $table->bigInteger('amount')->comment('Positive if received, negative if spent');
            $table->unsignedBigInteger('balance_after');
            $table->string('source', 30);
            $table->string('idempotency_key', 100)->unique()->comment('Stops the same event from being recorded twice');
            $table->nullableMorphs('reference');
            $table->foreignId('player_id')->nullable()->comment('The linked player that caused it, if any')->constrained('players');
            $table->foreignId('actor_account_id')->nullable()->comment('The staff member who made the change, if any')->constrained('accounts');
            $table->string('reason')->nullable();
            $table->timestamp('created_at');

            $table->index(['account_id', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('currency_transactions');
    }
};
