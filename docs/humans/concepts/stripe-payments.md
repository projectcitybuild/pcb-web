# Stripe Payments

Donations and packs of in-game currency are sold through Stripe. Donors can pay once or subscribe monthly, and each payment extends their donor perks. Currency packs are one-off purchases that add to the buyer's balance. Everything else in the shop is bought with that currency, not through Stripe: read [in-game currency](currency.md). Stripe Checkout takes the payment, and Laravel Cashier handles the Stripe customer and subscription records. Everything else (recording the payment, granting perks and crediting currency) is our code, driven by Stripe webhooks.

The webhook flow is covered in detail below. For what perks and grants are, read [roles, perks and permissions](roles-perks-and-permissions.md).

## How the pieces fit together

```mermaid
flowchart TD
    Browser -->|POST /donate/checkout| BeginCheckout[BeginDonationCheckout]
    BeginCheckout --> StripeCheckout[Stripe Checkout]
    StripeCheckout -.->|POST /stripe/webhook| Cashier[Cashier WebhookController]
    Cashier --> Listener[StripeEventListener]
    Listener --> Payment[(Payment)]
    Listener --> Outbox[(payment_fulfilment_outbox)]
    Listener -.->|after commit| PaymentCreated[PaymentCreated]
    Scheduler -.->|every minute, retries undelivered rows| PaymentCreated
    PaymentCreated -->|everything else| DonationListener[DonationListener]
    DonationListener --> ProcessDonation[ProcessDonation]
    DonationListener -->|fulfilled_at| Outbox
    PaymentCreated -->|currency packs| CurrencyPaymentListener[CurrencyPaymentListener]
    CurrencyPaymentListener --> CreditCurrencyPayment[CreditCurrencyPayment]
    CurrencyPaymentListener -->|fulfilled_at| Outbox
    Listener -->|refund or dispute| TakeBackCurrencyPayment[TakeBackCurrencyPayment]
    Listener -->|refund or dispute| TakeBackDonorPerks[TakeBackDonorPerks]
```

Stripe never tells us about a payment through the browser redirect. The success page doesn't grant anything. Only the webhook does, so a donor who closes the tab after paying still gets their perks.

## Where things live

| Concern | Location |
| --- | --- |
| Checkout start (one-off vs subscription) | `app/Domains/Donations/UseCases/BeginDonationCheckout.php` |
| Checkout route and controller | `app/Http/Controllers/Front/DonationController.php` |
| Stripe client binding | `app/Core/Domains/Payment/PaymentServiceProvider.php` |
| Webhook listener | `app/Core/Domains/Payment/Listeners/StripeEventListener.php` |
| Payment record creation | `app/Core/Domains/Payment/UseCases/RecordPayment.php` |
| Fulfilment outbox (delivery and retries) | `app/Core/Domains/Payment/Services/PaymentFulfilmentOutbox.php` |
| Scheduled outbox redispatch | `app/Console/Commands/DispatchPaymentFulfilments.php` (`payment-fulfilments:dispatch`, every minute, scheduled in `PaymentServiceProvider`) |
| Event deduplication | `app/Core/Domains/Idempotency/EventIdempotency.php` |
| Donation fulfilment listener | `app/Domains/Donations/Listeners/DonationListener.php` |
| Donation fulfilment | `app/Domains/Donations/UseCases/ProcessDonation.php` |
| Currency checkout start | `app/Domains/Shop/UseCases/BeginCurrencyCheckout.php` |
| Currency fulfilment | `app/Domains/Shop/Listeners/CurrencyPaymentListener.php` and `app/Domains/Shop/UseCases/CreditCurrencyPayment.php` |
| Refunds and disputes | `app/Core/Domains/Payment/UseCases/RecordRefund.php`, `app/Domains/Shop/UseCases/TakeBackCurrencyPayment.php` and `app/Domains/Donations/UseCases/TakeBackDonorPerks.php` |
| Customer link to accounts | `app/Models/Account.php` and `app/Core/Support/Cashier/CashierServiceProvider.php` |
| Price IDs per tier | `config/donations.php` |

`Account` is the Cashier "billable", so `accounts.stripe_id` is the Stripe customer ID. `RecordPayment` uses it to find which account paid.

## Checkout

`BeginDonationCheckout` looks up the Stripe price, then checks that a matching `stripe_products` row exists and is assigned to a donation tier. It then starts one of two flows:

- **Subscription** (`recurring` price): Cashier's `newSubscription()->checkout()`. Each monthly invoice is one month of perks.
- **One-off** (`one_time` price): `checkout()` with the chosen number of months as the line item quantity. The quantity becomes the number of months granted.

The `stripe_products` rows are what connect a Stripe price to a donation tier. If a price isn't in that table, checkout fails.

### Donations and currency packs

`stripe_products.kind` is `donation` or `currency`, and decides which listener fulfils a payment. `DonationListener` and `CurrencyPaymentListener` each check it in `shouldQueue()`, so only one of them runs and sets `fulfilled_at`. A payment for an unknown product goes to `DonationListener`, which fails and is retried.

Currency packs are created in the admin panel from a Stripe price ID, and `currency_amount` says how much the buyer gets. Neither can be changed and packs can't be deleted, because a checkout that is still open must give what it promised. Hide the pack and create a new one instead.

Payments for currency don't create a `Donation`, so they don't count towards the annual goal.

## Webhooks

### Endpoint and signature check

Cashier registers the webhook route at `POST /stripe/webhook`. The `stripe` prefix comes from `CASHIER_PATH`. This route is exempt from CSRF.

Cashier's `VerifyWebhookSignature` middleware checks the `Stripe-Signature` header against `STRIPE_WEBHOOK_SECRET`. Requests older than `STRIPE_WEBHOOK_TOLERANCE` seconds (default 300) are rejected.

!!! Danger

    The signature middleware is only attached when a webhook secret is set. If `STRIPE_WEBHOOK_SECRET` is empty, the endpoint accepts unsigned requests. Always set it in production.

The secret is read from `cashier.webhook.secret`. The `stripe.webhook` block in `config/services.php` isn't used by the signature check, so set `STRIPE_WEBHOOK_SECRET` in `.env` and don't rely on that block.

### What Cashier does and what we do

For every verified event, Cashier:

1. Dispatches `WebhookReceived` with the decoded payload.
2. Runs its own handler if it has one (for example, `customer.subscription.created` creates or updates the local subscription record).
3. Returns `200` for event types it doesn't handle.

We listen to `WebhookReceived` in `PaymentServiceProvider` and act on six types:

| Event | Meaning | What we do |
| --- | --- | --- |
| `checkout.session.completed` | A Checkout session finished | Records a payment for one-off purchases when `payment_status` is `paid`. Sessions that are `unpaid` (a delayed method is still pending) or `no_payment_required` (for example, fully discounted) are skipped. Subscription sessions are skipped in all cases. |
| `checkout.session.async_payment_succeeded` | A delayed payment method settled | Records the one-off payment the same way as above, once the session is `paid`. |
| `checkout.session.async_payment_failed` | A delayed payment method failed to settle | Logs a warning. Nothing is recorded and nothing is granted. |
| `invoice.paid` | An invoice was paid | Records a payment for each subscription invoice, including the first. |
| `charge.refunded` | A charge was partly or fully refunded | Updates `payments.refunded_amount`. A full refund also takes back the currency of a pack, or the months of donor perks that a donation added. A partial refund doesn't, so staff have to decide what to do. |
| `charge.dispute.funds_withdrawn` | The bank took the money back for a dispute | Takes back the same things as a full refund. |

Subscriptions are handled by `invoice.paid` only. The `checkout.session.completed` event also fires for subscriptions, so the listener returns early for those to avoid counting the payment twice.


### Event processing

`StripeEventListener` runs on the `critical` queue. The webhook request returns `200` as soon as `WebhookReceived` is dispatched, before the listener runs.

This has two consequences:

- A failure inside the listener doesn't reach Stripe. Stripe sees a success, so it won't retry. Look for failed jobs in the queue instead.
- Anything the listener needs has to exist by the time the job runs. Our failure modes are covered in the next section.
### Fulfilment outbox

The payment and a `payment_fulfilment_outbox` row are written in the same transaction, so a payment can't exist without its fulfilment row. The row has two separate timestamps, and they mean different things:

- `delivered_at` is set once `PaymentCreated` has been pushed to the queue. It only means the event was queued, not that any listener ran.
- `fulfilled_at` is set by `DonationListener` after `ProcessDonation` finishes. This is the only point at which a payment counts as fulfilled.

The lifecycle is:

1. `StripeEventListener` saves the payment and the outbox row (both timestamps `NULL`), then dispatches `PaymentCreated` with `DB::afterCommit()`, so listeners never see a rolled-back payment.
2. If the push succeeds, `delivered_at` is set. If it fails, the row stays undelivered and `next_attempt_at` is pushed out with exponential backoff (5 seconds, doubling, capped at 15 minutes).
3. `payment-fulfilments:dispatch` runs every minute and picks up undelivered rows that are due. Each dispatch claims its row with a 5-minute lease so two dispatchers don't push the same payment at once.
4. If `DonationListener` fails permanently after the queue's retries, its `failed()` method clears `delivered_at` and records the error. The scheduled command then dispatches the payment again. Once `fulfilled_at` is set, the row is never reopened.

A row can be dispatched more than once, for example if the process dies after the push but before `delivered_at` is written. Downstream listeners must stay idempotent.


## Pitfalls

#### The webhook endpoint must be subscribed to refunds and disputes.

Stripe only sends the event types selected for the endpoint. Without `charge.refunded` and `charge.dispute.funds_withdrawn`, refunded buyers keep their currency and donor perks.

#### Refunds are only matched if the payment intent is stored.

Refund and dispute events are matched by `payments.stripe_payment_intent`. Older payments don't have it, and subscription payments only have it since 27 December 2026. Events without a match are only logged (`No payment found for Stripe event`), so remove those perks by hand in the admin panel.

Invoices only include the payment intent if the webhook endpoint uses a Stripe API version before `2025-03-31`. Check this before you upgrade the version of the endpoint.

#### A refund only takes back the months of that donation.

`TakeBackDonorPerks` moves the expiry date of the perk back by the number of months that were paid for. Months from other donations stay. If the new date is in the past, `donor-perks:expire` removes the donor role, and tells the donor, 12 hours after that date.

#### Currency that was already spent can't be taken back.

A balance can't go below zero. If a buyer spent some of the currency before the money was returned, we take what is left and raise a [security alert](auditing-and-alerting.md#security-alerts). Staff can then revoke what the buyer bought on the Purchases page.

#### A won dispute doesn't restore currency or donor perks.

`charge.dispute.funds_reinstated` isn't handled.

#### Stripe redeliveries are deduplicated, but only through the receipt.

Stripe redelivers events it considers unacknowledged. `StripeEventListener` records each event in `event_receipts` (provider `stripe`, scope = the Connect account or `platform`) via `EventIdempotency`, so a redelivered event is skipped. `payments.stripe_reference` (unique, the checkout session or invoice ID) and `donations.payment_id` (unique) are a second guard for the same payment arriving under a different event ID. If you add a new Stripe event type, make sure it goes through the same `recordPaymentOnce()` path.

#### Stripe API calls happen outside the transaction.

The listener fetches line items and prices from Stripe before it opens the idempotency transaction, so no network calls run while the receipt row is locked. Keep it that way.



#### Missing `stripe_products` rows fail fulfilment.

`ProcessDonation` throws if no `stripe_products` row matches the product and price. The `Payment` and its outbox row are already committed, so the payment is kept and the donation stays unfulfilled. The queue retries the listener first. If those retries are exhausted, `DonationListener::failed()` reopens the outbox row and the scheduled dispatcher keeps retrying with backoff until the row exists. `payment_fulfilment_outbox.last_error` shows the most recent failure.

#### An unlinked customer gives a donation with no perks.

If `stripe_id` doesn't match any account, `RecordPayment` saves the payment with `account_id` set to `null`. `ProcessDonation` then records a donation with no account and grants nothing. Watch for these in the logs (`Payment had no account to fulfill a donation`).

#### `invoice.paid` takes the first line item only.

The listener assumes one line per invoice, which matches how our subscription prices are set up. If a price with multiple line items is ever added, that code needs updating.


#### Subscriptions grant one month per invoice.

Subscription checkouts don't pass a quantity, so each invoice's line quantity is `1`.

#### Delayed payment methods aren't configured in code.

`BeginDonationCheckout` sets neither `payment_method_types` nor `automatic_payment_methods`. Stripe's defaults (or the dashboard settings) decide which methods appear. Delayed methods such as bank debits complete the session as `unpaid`, so nothing is recorded at that point. The payment is recorded when `checkout.session.async_payment_succeeded` arrives. If the payment fails, `checkout.session.async_payment_failed` is only logged. Confirm the dashboard setup before enabling one.

## Configuration

| Variable | Purpose |
| --- | --- |
| `STRIPE_KEY` | Publishable key, read by Cashier as `cashier.key` |
| `STRIPE_SECRET` | Secret key, used for the `StripeClient` and Cashier API calls |
| `STRIPE_WEBHOOK_SECRET` | Signing secret for the webhook endpoint. Required in production. |
| `STRIPE_WEBHOOK_TOLERANCE` | Maximum age of a signed webhook, in seconds. Defaults to `300`. |
| `CASHIER_PATH` | URL prefix for the Cashier routes. Defaults to `stripe`. |
| `CASHIER_CURRENCY` | Default currency for Cashier. Set to `usd` in `.env.example`. |
| `STRIPE_PRICE_ID_{TIER}_ONEOFF` / `_SUBSCRIPTION` | Price IDs per donation tier (`COPPER`, `IRON`, `DIAMOND`). Defaults are in `config/donations.php`. |

## Testing

`tests/Integration/Core/Domains/Payment/Listeners/StripeEventListenerTest.php` calls the listener directly with the JSON fixtures in `storage/testing/stripe/`. It checks that the right `Payment` row is written and that `PaymentCreated` is dispatched.

`tests/Integration/Domains/Donations/DonationWebhookFulfilmentTest.php` posts signed events to `/stripe/webhook`, with Stripe's API faked, and checks the donation is fulfilled exactly once.

`tests/E2E/donations.spec.ts` runs the whole flow for real against Stripe test mode: it logs in, donates through the donate page and Stripe's hosted Checkout, and waits for the forwarded webhook to record the donation and grant the perk. It covers one-off donations for a chosen number of months, subscriptions, months stacking onto a perk the donor already has, public and anonymous listing in Recent Supporters, leaving Checkout without paying, and guests being asked to log in. It drives the running app and writes to its database. CI runs it in the `e2e-test` job of `.github/workflows/test.yml`, which needs a Stripe test-mode secret key in the `STRIPE_TEST_SECRET_KEY` repository secret and skips fork and Dependabot pull requests. Locally, run it with `just test-e2e`, which also starts the `stripe-cli` forwarder. `STRIPE_WEBHOOK_SECRET` must match the signing secret in the `stripe-cli` log (see the README's Payments section).
