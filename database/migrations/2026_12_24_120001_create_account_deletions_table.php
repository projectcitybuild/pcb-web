<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_deletions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->nullable()->unique()->constrained('accounts');
            $table->unsignedBigInteger('requested_by_account_id')->nullable()->comment('Null when the owner asked');
            $table->string('risk_level', 10);
            $table->unsignedInteger('risk_score');
            $table->json('risk_reasons');
            $table->json('player_ids')->nullable();
            $table->longText('archive')->nullable()->comment('Encrypted');
            $table->string('email_hash', 64)->nullable()->index();
            $table->dateTime('scrub_due_at');
            $table->dateTime('scrubbed_at')->nullable();
            $table->dateTime('archive_expires_at')->nullable();
            $table->dateTime('hash_expires_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_deletions');
    }
};
