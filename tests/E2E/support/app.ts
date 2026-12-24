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
    /** Removes MFA from the account; null unless it has MFA */
    backup_code: string | null,
}

export interface AccountState {
    exists: boolean,
    activated: boolean,
    mfa_enabled: boolean,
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

/** Creates a fresh account, which is activated and without MFA unless a variant says otherwise. */
export function createAccount(variant?: 'unactivated' | 'mfa'): TestAccount {
    return runFixture<TestAccount>('create-account', ...(variant ? [variant] : []))
}

/** What the app has recorded for the account with the email address. */
export function accountState(email: string): AccountState {
    return runFixture<AccountState>('account-state', email)
}

/** The code to enter at the account's two-factor prompt. */
export function totpCode(account: TestAccount): string {
    return runFixture<{ code: string }>('totp-code', account.id).code
}

/** Lets the tests' browser log in again after using up its attempts for the minute. */
export function clearLoginThrottle(): void {
    runFixture('clear-login-throttle')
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
