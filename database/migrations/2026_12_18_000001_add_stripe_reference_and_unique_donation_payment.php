<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds a unique Stripe reference (checkout session or invoice ID) to each payment, and makes each payment
     * fulfil at most one donation. These are backstops for duplicate Stripe webhooks that slip past event receipts.
     *
     * event_receipts.event_id becomes a string because Stripe event IDs (evt_...) are not UUIDs.
     */
    public function up(): void
    {
        $this->assertNoPaymentsWithMultipleDonations();

        Schema::table('event_receipts', function (Blueprint $table) {
            $table->string('event_id', 255)->change();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('stripe_reference', 255)
                ->nullable()
                ->unique('payments_stripe_reference_unique');
        });

        Schema::table('donations', function (Blueprint $table) {
            $table->unique('payment_id', 'donations_payment_id_unique');
        });
    }

    /**
     * Lists every payment that already has more than one donation, with the donation IDs, so they can be cleaned up
     * manually before the unique index can be added.
     *
     * @throws RuntimeException
     */
    private function assertNoPaymentsWithMultipleDonations(): void
    {
        $duplicatePaymentIds = DB::table('donations')
            ->whereNotNull('payment_id')
            ->groupBy('payment_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('payment_id');

        if ($duplicatePaymentIds->isEmpty()) {
            return;
        }

        $donationIdsByPaymentId = DB::table('donations')
            ->whereIn('payment_id', $duplicatePaymentIds)
            ->orderBy('id')
            ->get(['id', 'payment_id'])
            ->groupBy('payment_id');

        $lines = $duplicatePaymentIds->sort()->map(
            fn (int $paymentId): string => sprintf(
                '  payment_id %d: donation_ids [%s]',
                $paymentId,
                $donationIdsByPaymentId[$paymentId]->pluck('id')->implode(', '),
            ),
        );

        throw new RuntimeException(
            "Cannot add a unique index on donations.payment_id: {$duplicatePaymentIds->count()} payment(s) have multiple donations.\n"
            .$lines->implode("\n")."\n"
            .'Delete the extra donations so each payment has at most one donation, then re-run the migration.',
        );
    }

    /**
     * Only reversible while every receipt belongs to a server, because event_id reverts to a UUID.
     */
    public function down(): void
    {
        if (DB::table('event_receipts')->where('provider', '!=', 'server')->exists()) {
            throw new RuntimeException('Cannot revert: non-server event receipts exist.');
        }

        Schema::table('donations', function (Blueprint $table) {
            $table->dropUnique('donations_payment_id_unique');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique('payments_stripe_reference_unique');
            $table->dropColumn('stripe_reference');
        });

        Schema::table('event_receipts', function (Blueprint $table) {
            $table->uuid('event_id')->change();
        });
    }
};
