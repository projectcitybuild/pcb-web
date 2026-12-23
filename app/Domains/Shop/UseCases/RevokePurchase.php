<?php

namespace App\Domains\Shop\UseCases;

use App\Domains\Perks\UseCases\RevokePerk;
use App\Models\Payment;
use App\Models\PerkGrant;
use Illuminate\Support\Facades\DB;

final class RevokePurchase
{
    public function __construct(
        private readonly RevokePerk $revokePerk,
    ) {}

    /**
     * Ends every perk that the payment granted.
     */
    public function execute(Payment $payment, string $reason): void
    {
        DB::transaction(function () use ($payment, $reason): void {
            // Serialises this with the payment's fulfilment
            Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            // A locking read also sees grants committed after this transaction's snapshot was taken
            PerkGrant::where('payment_id', $payment->id)
                ->lockForUpdate()
                ->get()
                ->each(fn (PerkGrant $grant) => $this->revokePerk->execute($grant, $reason));
        });
    }
}
