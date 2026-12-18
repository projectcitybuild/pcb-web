<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Records when the listener finished fulfilling the payment, which is distinct from `delivered_at` (queued).
     */
    public function up(): void
    {
        Schema::table('payment_fulfilment_outbox', function (Blueprint $table) {
            $table->dateTime('fulfilled_at', 6)->nullable()->after('delivered_at');
        });
    }

    public function down(): void
    {
        Schema::table('payment_fulfilment_outbox', function (Blueprint $table) {
            $table->dropColumn('fulfilled_at');
        });
    }
};
