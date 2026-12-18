<?php

namespace App\Console\Commands;

use App\Core\Domains\Payment\Services\PaymentFulfilmentOutbox;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('payment-fulfilments:dispatch')]
#[Description('Dispatch PaymentCreated for payments whose fulfilment is still pending')]
final class DispatchPaymentFulfilments extends Command
{
    public function handle(PaymentFulfilmentOutbox $outbox): int
    {
        $count = $outbox->dispatchDue();

        $this->info("Dispatched {$count} payment fulfilment(s).");

        return self::SUCCESS;
    }
}
