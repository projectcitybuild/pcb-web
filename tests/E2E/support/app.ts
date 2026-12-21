import { execFileSync } from 'node:child_process'
import path from 'node:path'

/**
 * Reaches into the running app through tests/E2E/support/fixtures.php, for the setup and checks that
 * a browser can't do. Runs in the CLI container, which shares the app's database.
 */
const fixturesScript = path.resolve(__dirname, 'fixtures.php')

function runFixture<T>(command: string, ...args: (string | number)[]): T {
    const output = execFileSync('php', [fixturesScript, command, ...args.map(String)], {
        cwd: path.resolve(__dirname, '../../..'),
        encoding: 'utf8',
    })

    return JSON.parse(output) as T
}

export interface TestAccount {
    id: number,
    email: string,
    username: string,
    password: string,
}

export interface DonationState {
    is_donor: boolean,
    donations: { amount: number, is_public: boolean, created_at: string }[],
    perks: { tier: string | null, is_active: boolean, expires_at: string | null }[],
}

/** Makes sure every configured donation price is mapped to a tier, and the donor role exists. */
export function prepareDonationCatalogue(): void {
    runFixture('prepare-donation-catalogue')
}

/** Creates a fresh, activated account to donate with. */
export function createAccount(): TestAccount {
    return runFixture<TestAccount>('create-account')
}

/**
 * Gives the account an active perk of the tier, as an earlier donation would have.
 *
 * @returns When the perk runs out
 */
export function grantActivePerk(account: TestAccount, tierName: string, monthsLeft: number): string {
    return runFixture<{ expires_at: string }>('grant-active-perk', account.id, tierName, monthsLeft).expires_at
}

/** What the app has recorded for the account's donations so far. */
export function donationState(account: TestAccount): DonationState {
    return runFixture<DonationState>('donation-state', account.id)
}

/** The prices of the account's active Stripe subscriptions, asked of Stripe rather than the app. */
export function activeStripeSubscriptionPrices(account: TestAccount): string[] {
    return runFixture<{ prices: string[] }>('active-stripe-subscriptions', account.id).prices
}

/** Deletes the account's Stripe test customer, cancelling any subscription the test started. */
export function deleteStripeCustomer(account: TestAccount): void {
    runFixture('delete-stripe-customer', account.id)
}
