<?php

/**
 * Prepares and inspects the local app's database for the end-to-end tests.
 *
 * The end-to-end tests drive the running app, so this works on its database (not the `testing` one)
 * and never refreshes it. Each command prints JSON for the Playwright tests to read.
 *
 *   php tests/E2E/support/fixtures.php prepare-donation-catalogue
 *   php tests/E2E/support/fixtures.php create-account [unactivated|mfa]
 *   php tests/E2E/support/fixtures.php account-state {email}
 *   php tests/E2E/support/fixtures.php totp-code {accountId}
 *   php tests/E2E/support/fixtures.php clear-login-throttle
 *   php tests/E2E/support/fixtures.php grant-active-perk {accountId} {tierName} {monthsLeft}
 *   php tests/E2E/support/fixtures.php donation-state {accountId}
 *   php tests/E2E/support/fixtures.php active-stripe-subscriptions {accountId}
 *   php tests/E2E/support/fixtures.php delete-stripe-customer {accountId}
 */

use App\Models\Account;
use App\Models\Donation;
use App\Models\DonationPerk;
use App\Models\DonationTier;
use App\Models\Role;
use App\Models\StripeProduct;
use Database\Factories\AccountFactory;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Stripe\StripeClient;

require __DIR__.'/../../../vendor/autoload.php';

$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

/**
 * Makes sure every price in config/donations.php is sold as a donation tier, and that the donor role exists.
 * Existing rows are kept, so this is safe to run against a seeded database.
 *
 * @return array{tiers: list<string>}
 */
function prepareDonationCatalogue(): array
{
    if (! Role::where('name', 'donator')->exists()) {
        Role::factory()->donor()->create();
    }

    $stripe = app(StripeClient::class);
    $tierNames = [];

    foreach (config('donations.price_ids') as $tierKey => $priceIds) {
        $tier = DonationTier::where('name', $tierKey)->first()
            ?? DonationTier::create([
                'name' => $tierKey,
                'role_id' => Role::factory()->create([
                    'name' => $tierKey.' tier',
                    'minecraft_name' => $tierKey.'_tier',
                ])->id,
            ]);
        $tierNames[] = $tier->name;

        foreach ($priceIds as $priceId) {
            StripeProduct::firstOrCreate(
                ['price_id' => $priceId],
                [
                    'product_id' => $stripe->prices->retrieve($priceId)->product,
                    'donation_tier_id' => $tier->id,
                ],
            );
        }
    }

    return ['tiers' => $tierNames];
}

/**
 * Creates an account with an address that marks it as end-to-end test data. It is activated and without MFA
 * unless a variant says otherwise.
 *
 * @param  ?string  $variant  "unactivated", or "mfa" for one with two-factor authentication turned on
 * @return array{id: int, email: string, username: string, password: string, backup_code: ?string}
 */
function createAccount(?string $variant = null): array
{
    $uniqueSuffix = Str::lower(Str::random(10));
    $factory = Account::factory()->passwordHashed();
    $factory = match ($variant) {
        null => $factory,
        'unactivated' => $factory->unactivated(),
        'mfa' => $factory->hasFinishedTotp(),
        default => throw new InvalidArgumentException('Unknown account variant ['.$variant.']'),
    };
    $account = $factory->create([
        'email' => 'e2e-'.$uniqueSuffix.'@example.com',
        'username' => 'e2e_'.$uniqueSuffix,
    ]);

    return [
        'id' => $account->id,
        'email' => $account->email,
        'username' => $account->username,
        'password' => AccountFactory::UNHASHED_PASSWORD,
        'backup_code' => $account->totp_backup_code === null ? null : Crypt::decryptString($account->totp_backup_code),
    ];
}

/**
 * What the app has recorded for the account with the email address.
 *
 * @return array{exists: bool, activated: bool, mfa_enabled: bool}
 */
function accountState(string $email): array
{
    $account = Account::whereEmail($email)->first();

    return [
        'exists' => $account !== null,
        'activated' => (bool) $account?->activated,
        'mfa_enabled' => (bool) $account?->is_totp_enabled,
    ];
}

/**
 * The code the account's authenticator app would show now, or the code the app accepts when TOTP_BYPASS is on.
 *
 * @return array{code: string}
 */
function totpCode(int $accountId): array
{
    if (config('auth.totp.bypass')) {
        return ['code' => '0000'];
    }

    $secret = Crypt::decryptString(Account::findOrFail($accountId)->totp_secret);

    return ['code' => app(Google2FA::class)->getCurrentOtp($secret)];
}

/**
 * Resets the login rate limit of the browser that runs the tests. Every test logs in from that one address.
 *
 * @return array{cleared: bool}
 */
function clearLoginThrottle(): array
{
    // The key ThrottleRequests makes for the "login" limiter, which limits by IP address
    RateLimiter::clear(md5('login'.gethostbyname('playwright')));

    return ['cleared' => true];
}

/**
 * Gives the account an active perk of the tier, as an earlier donation would have, that runs out after the given
 * number of months.
 *
 * @return array{expires_at: string}
 */
function grantActivePerk(int $accountId, string $tierName, int $monthsLeft): array
{
    $account = Account::findOrFail($accountId);
    $tier = DonationTier::where('name', $tierName)->firstOrFail();
    $donation = Donation::factory()->create([
        'account_id' => $account->id,
        'created_at' => now()->subMonth(),
    ]);
    $perk = DonationPerk::factory()->create([
        'account_id' => $account->id,
        'donation_id' => $donation->id,
        'donation_tier_id' => $tier->id,
        'is_active' => true,
        'expires_at' => now()->addMonths($monthsLeft),
    ]);

    return ['expires_at' => $perk->expires_at->toIso8601String()];
}

/**
 * Everything a donation should have left on the account once its Stripe webhook has been processed.
 *
 * @return array{
 *     is_donor: bool,
 *     donations: list<array{amount: int, is_public: bool, created_at: string}>,
 *     perks: list<array{tier: ?string, is_active: bool, expires_at: ?string}>,
 * }
 */
function donationState(int $accountId): array
{
    $account = Account::with(['donations', 'donationPerks.donationTier', 'roles'])->findOrFail($accountId);

    return [
        'is_donor' => $account->roles->contains('name', 'donator'),
        'donations' => $account->donations
            ->map(fn (Donation $donation): array => [
                'amount' => (int) $donation->amount,
                'is_public' => $donation->is_public,
                'created_at' => $donation->created_at->toIso8601String(),
            ])
            ->values()
            ->all(),
        'perks' => $account->donationPerks
            ->map(fn (DonationPerk $perk): array => [
                'tier' => $perk->donationTier?->name,
                'is_active' => (bool) $perk->is_active,
                'expires_at' => $perk->expires_at?->toIso8601String(),
            ])
            ->values()
            ->all(),
    ];
}

/**
 * The prices of the account's active subscriptions, as Stripe has them.
 *
 * @return array{prices: list<string>}
 */
function activeStripeSubscriptions(int $accountId): array
{
    $account = Account::findOrFail($accountId);
    if ($account->stripe_id === null) {
        return ['prices' => []];
    }

    $subscriptions = app(StripeClient::class)->subscriptions->all([
        'customer' => $account->stripe_id,
        'status' => 'active',
    ]);
    $prices = [];
    foreach ($subscriptions->data as $subscription) {
        foreach ($subscription->items->data as $item) {
            $prices[] = $item->price->id;
        }
    }

    return ['prices' => $prices];
}

/**
 * Deletes the account's Stripe test customer, which also cancels any subscription the test started.
 *
 * @return array{deleted: bool}
 */
function deleteStripeCustomer(int $accountId): array
{
    $account = Account::findOrFail($accountId);
    if ($account->stripe_id === null) {
        return ['deleted' => false];
    }

    app(StripeClient::class)->customers->delete($account->stripe_id);

    return ['deleted' => true];
}

$command = $argv[1] ?? null;
$accountId = isset($argv[2]) ? (int) $argv[2] : null;

$result = match ($command) {
    'prepare-donation-catalogue' => prepareDonationCatalogue(),
    'create-account' => createAccount($argv[2] ?? null),
    'account-state' => accountState($argv[2]),
    'totp-code' => totpCode($accountId),
    'clear-login-throttle' => clearLoginThrottle(),
    'grant-active-perk' => grantActivePerk($accountId, $argv[3], (int) $argv[4]),
    'donation-state' => donationState($accountId),
    'active-stripe-subscriptions' => activeStripeSubscriptions($accountId),
    'delete-stripe-customer' => deleteStripeCustomer($accountId),
    default => throw new InvalidArgumentException('Unknown command ['.$command.']'),
};

echo json_encode($result, JSON_THROW_ON_ERROR).PHP_EOL;
