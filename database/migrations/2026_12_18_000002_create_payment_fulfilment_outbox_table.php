<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Records each payment that still has to dispatch PaymentCreated for fulfilment. The row is written in the same
     * transaction as the payment, so a payment cannot exist without its pending fulfilment.
     */
    public function up(): void
    {
        Schema::create('payment_fulfilment_outbox', function (Blueprint $table) {
            $table->foreignId('payment_id')->primary()->constrained('payments')->cascadeOnDelete();
            $table->unsignedInteger('attempt_count')->default(0);
            $table->dateTime('next_attempt_at', 6);
            $table->dateTime('delivered_at', 6)->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps(6);

            $table->index(['delivered_at', 'next_attempt_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_fulfilment_outbox');
    }
};
