<?php

namespace App\Domains\AccountDeletion\Services;

use App\Models\Account;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\InvalidRequestException;
use Stripe\StripeClient;

/**
 * Asks Stripe directly, so that the answer does not depend on our copy of the subscriptions being up to date.
 */
final class AccountBilling
{
    /** Subscription statuses that can still charge the customer */
    private const array CHARGEABLE_STATUSES = ['active', 'trialing', 'past_due', 'unpaid', 'incomplete', 'paused'];

    public function __construct(private readonly StripeClient $stripeClient) {}

    /**
     * Why the owner cannot ask for deletion yet.
     *
     * @return list<string>
     *
     * @throws ApiErrorException
     */
    public function blockers(Account $account): array
    {
        if ($account->stripe_id === null) {
            return [];
        }

        try {
            $blockers = [];

            foreach ($this->renewingSubscriptions($account->stripe_id) as $subscription) {
                $blockers['subscription'] = 'You have an active subscription. Cancel it from your billing page first.';
            }

            $invoices = $this->stripeClient->invoices->all([
                'customer' => $account->stripe_id,
                'status' => 'open',
                'limit' => 1,
            ]);
            if (count($invoices->data) > 0) {
                $blockers['invoice'] = 'You have an unpaid invoice. Pay it from your billing page, or contact staff.';
            }

            $intents = $this->stripeClient->paymentIntents->all([
                'customer' => $account->stripe_id,
                'limit' => 100,
            ]);
            foreach ($intents->data as $intent) {
                if ($intent->status === 'processing') {
                    $blockers['payment'] = 'You have a payment that is still processing. Try again once it has finished.';
                }
            }

            return array_values($blockers);
        } catch (InvalidRequestException $exception) {
            if ($exception->getStripeCode() !== 'resource_missing') {
                throw $exception;
            }

            return [];
        }
    }

    /**
     * What deleting the account does to its subscriptions, or null if it has none.
     *
     * @throws ApiErrorException
     */
    public function deletionWarning(Account $account): ?string
    {
        if ($account->stripe_id === null) {
            return null;
        }

        try {
            $warnings = [];

            if ($this->renewingSubscriptions($account->stripe_id) !== []) {
                $warnings[] = 'This account has an active subscription. It will be cancelled immediately, without a refund.';
            }
            if ($this->endingSubscriptions($account->stripe_id) !== []) {
                $warnings[] = 'This account has a cancelled subscription with time left. It ends at the scrub, and any paid time left is lost.';
            }

            return $warnings === [] ? null : implode(' ', $warnings);
        } catch (InvalidRequestException $exception) {
            if ($exception->getStripeCode() !== 'resource_missing') {
                throw $exception;
            }

            return null;
        }
    }

    /**
     * Stops future charges. Used when staff delete an account, as its owner can no longer cancel.
     *
     * @throws ApiErrorException
     */
    public function cancelSubscriptions(Account $account): void
    {
        if ($account->stripe_id === null) {
            return;
        }

        try {
            foreach ($this->renewingSubscriptions($account->stripe_id) as $subscriptionId) {
                $this->stripeClient->subscriptions->cancel($subscriptionId);
            }
        } catch (InvalidRequestException $exception) {
            if ($exception->getStripeCode() !== 'resource_missing') {
                throw $exception;
            }
        }
    }

    /**
     * Subscriptions that have not been cancelled.
     *
     * @return list<string>
     */
    private function renewingSubscriptions(string $customerId): array
    {
        return $this->chargeableSubscriptions($customerId, ending: false);
    }

    /**
     * Subscriptions that have been cancelled but have not finished yet.
     *
     * @return list<string>
     */
    private function endingSubscriptions(string $customerId): array
    {
        return $this->chargeableSubscriptions($customerId, ending: true);
    }

    /**
     * @return list<string>
     */
    private function chargeableSubscriptions(string $customerId, bool $ending): array
    {
        $subscriptions = $this->stripeClient->subscriptions->all([
            'customer' => $customerId,
            'status' => 'all',
            'limit' => 100,
        ]);

        $matching = [];
        foreach ($subscriptions->data as $subscription) {
            $isEnding = ($subscription->cancel_at_period_end ?? false) || ($subscription->cancel_at ?? null) !== null;

            if (in_array($subscription->status, self::CHARGEABLE_STATUSES, true) && $isEnding === $ending) {
                $matching[] = $subscription->id;
            }
        }

        return $matching;
    }
}
