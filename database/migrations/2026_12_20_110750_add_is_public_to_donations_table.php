<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds an opt-in flag for naming the donor of a donation on the donate page, which otherwise shows it as
     * anonymous. Existing donations default to anonymous, since their donors were never asked.
     *
     * Payments also keep the Stripe checkout metadata, so the donor's choice survives the webhook and any fulfilment
     * retry from the outbox.
     */
    public function up(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->boolean('is_public')->default(false)->after('amount');
            $table->index('created_at');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->json('metadata')->nullable()->after('unit_quantity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('metadata');
        });

        Schema::table('donations', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropColumn('is_public');
        });
    }
};
