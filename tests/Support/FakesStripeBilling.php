<?php

namespace Tests\Support;

/**
 * Registers the Stripe responses that account deletion reads to find out what a customer is still being billed for.
 */
trait FakesStripeBilling
{
    /**
     * @param  list<array<string, mixed>>  $subscriptions
     * @param  list<array<string, mixed>>  $invoices
     * @param  list<array<string, mixed>>  $intents
     */
    protected function fakeBilling(
        FakeStripeHttpClient $stripe,
        array $subscriptions = [],
        array $invoices = [],
        array $intents = [],
    ): void {
        foreach (['subscriptions' => $subscriptions, 'invoices' => $invoices, 'payment_intents' => $intents] as $resource => $data) {
            $stripe->respond('get', "/v1/$resource", ['object' => 'list', 'data' => $data, 'has_more' => false]);
        }
    }
}
