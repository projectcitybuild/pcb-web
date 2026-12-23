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
        Schema::create('perks', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('additional_homes')->default(0);
            $table->string('stacking', 20)->comment('Whether another grant adds time (extend) or amount (stack)');
            $table->timestamps();
        });

        Schema::create('perk_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perk_id')->constrained('perks')->cascadeOnDelete();
            $table->string('node')->comment('Minecraft permission node, unrelated to web permissions');
            $table->unique(['perk_id', 'node']);
        });

        Schema::create('perk_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts');
            $table->foreignId('perk_id')->constrained('perks');
            $table->string('source', 20);
            $table->foreignId('payment_id')->nullable()->constrained('payments');
            $table->unsignedInteger('quantity')->default(1);
            $table->dateTime('starts_at');
            $table->dateTime('expires_at')->nullable()->comment('Null if the grant is permanent');
            $table->dateTime('revoked_at')->nullable();
            $table->string('revoke_reason')->nullable();
            $table->timestamps();

            $table->unique(['payment_id', 'perk_id']);
            $table->index(['account_id', 'revoked_at', 'expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('perk_grants');
        Schema::dropIfExists('perk_permissions');
        Schema::dropIfExists('perks');
    }
};
