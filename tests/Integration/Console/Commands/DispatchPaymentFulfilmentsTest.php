<?php

use App\Core\Domains\Payment\Events\PaymentCreated;
use App\Core\Domains\Payment\Services\PaymentFulfilmentOutbox;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

it('dispatches due payment fulfilments and reports how many were dispatched', function () {
    Event::fake([PaymentCreated::class]);
    $this->travelTo('2026-03-01 10:00:00');
    $outbox = app(PaymentFulfilmentOutbox::class);
    $due = Payment::factory()->create();
    $outbox->enqueue($due);
    $notDue = Payment::factory()->create();
    $outbox->enqueue($notDue);
    DB::table('payment_fulfilment_outbox')->where('payment_id', $notDue->id)->update(['next_attempt_at' => '2026-03-01 10:05:00']);

    $this->artisan('payment-fulfilments:dispatch')
        ->expectsOutput('Dispatched 1 payment fulfilment(s).')
        ->assertSuccessful();

    Event::assertDispatched(PaymentCreated::class, fn (PaymentCreated $event): bool => $event->payment->is($due));
    Event::assertDispatchedTimes(PaymentCreated::class, 1);
});
