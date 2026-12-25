<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Real money now only buys in-game currency, and only currency buys perks.
     */
    public function up(): void
    {
        // Nobody should have bought a perk with real money yet. If somebody did, that record must not be lost.
        throw_if(
            DB::table('perk_grants')->whereNotNull('payment_id')->exists(),
            'Some perks were bought with real money. Move them to shop purchases before running this migration.',
        );

        Schema::create('shop_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('price')->comment('In-game currency');
            $table->boolean('is_listed')->default(false)->comment('Whether the item can be bought');
            $table->timestamps();
        });

        Schema::create('shop_item_perks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_item_id')->constrained('shop_items')->cascadeOnDelete();
            $table->foreignId('perk_id')->constrained('perks');
            $table->unsignedInteger('duration_months')->nullable()->comment('Null if the perk is permanent');
            $table->unique(['shop_item_id', 'perk_id']);
        });

        Schema::create('shop_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts');
            $table->foreignId('shop_item_id')->constrained('shop_items');
            $table->unsignedInteger('price')->comment('In-game currency that was paid');
            $table->uuid('idempotency_key')->comment('Stops a form that is sent twice from buying twice');
            $table->dateTime('revoked_at')->nullable();
            $table->boolean('is_refunded')->default(false)->comment('Whether the currency was given back');
            $table->timestamps();

            $table->unique(['account_id', 'idempotency_key']);
        });

        Schema::table('perk_grants', function (Blueprint $table) {
            $table->dropForeign(['payment_id']);
            $table->dropUnique(['payment_id', 'perk_id']);
            $table->dropColumn('payment_id');
            $table->foreignId('shop_purchase_id')->nullable()->after('source')->constrained('shop_purchases');
            $table->unique(['shop_purchase_id', 'perk_id']);
        });

        Schema::dropIfExists('product_perks');
        DB::table('stripe_products')->where('kind', 'shop')->delete();
        Schema::table('stripe_products', function (Blueprint $table) {
            $table->unsignedInteger('currency_amount')->nullable()->comment('In-game currency that the buyer gets');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('stripe_products')->where('kind', 'currency')->delete();
        Schema::table('stripe_products', function (Blueprint $table) {
            $table->dropColumn('currency_amount');
        });

        Schema::create('product_perks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stripe_product_id')->constrained('stripe_products')->cascadeOnDelete();
            $table->foreignId('perk_id')->constrained('perks');
            $table->unsignedInteger('duration_months')->nullable()->comment('Null if the perk is permanent');
            $table->unique(['stripe_product_id', 'perk_id']);
        });

        Schema::table('perk_grants', function (Blueprint $table) {
            $table->dropForeign(['shop_purchase_id']);
            $table->dropUnique(['shop_purchase_id', 'perk_id']);
            $table->dropColumn('shop_purchase_id');
            $table->foreignId('payment_id')->nullable()->after('source')->constrained('payments');
            $table->unique(['payment_id', 'perk_id']);
        });

        Schema::dropIfExists('shop_purchases');
        Schema::dropIfExists('shop_item_perks');
        Schema::dropIfExists('shop_items');
    }
};
