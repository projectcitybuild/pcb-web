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
        Schema::table('stripe_products', function (Blueprint $table) {
            $table->string('kind', 20)->default('donation')->after('id')->comment('Decides how a payment is fulfilled');
            $table->string('name')->nullable()->after('kind');
            $table->text('description')->nullable()->after('name');
            $table->unsignedInteger('unit_amount')->nullable()->comment('Copied from the Stripe price, which cannot change');
            $table->string('currency', 3)->nullable();
            $table->boolean('is_listed')->default(false)->comment('Whether the product can be bought in the shop');
        });

        Schema::create('product_perks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stripe_product_id')->constrained('stripe_products')->cascadeOnDelete();
            $table->foreignId('perk_id')->constrained('perks');
            $table->unsignedInteger('duration_months')->nullable()->comment('Null if the perk is permanent');
            $table->unique(['stripe_product_id', 'perk_id']);
        });

        Schema::table('perks', function (Blueprint $table) {
            $table->unsignedInteger('max_quantity')->nullable()->after('stacking')
                ->comment('Most units of a stackable perk that an account can buy. Null if unlimited');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('stripe_payment_intent')->nullable()->index();
            $table->unsignedInteger('refunded_amount')->default(0);
            $table->dateTime('reversed_at')->nullable()->comment('When all of the money was returned to the customer');
            $table->string('reversal_reason', 20)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['stripe_payment_intent', 'refunded_amount', 'reversed_at', 'reversal_reason']);
        });

        Schema::table('perks', function (Blueprint $table) {
            $table->dropColumn('max_quantity');
        });

        Schema::dropIfExists('product_perks');

        Schema::table('stripe_products', function (Blueprint $table) {
            $table->dropColumn(['kind', 'name', 'description', 'unit_amount', 'currency', 'is_listed']);
        });
    }
};
