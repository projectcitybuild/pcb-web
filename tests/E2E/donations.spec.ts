import { test as base, expect, type Page } from '@playwright/test'
import {
    activeStripeSubscriptionPrices,
    createAccount,
    deleteStripeCustomer,
    donationState,
    grantActivePerk,
    type DonationState,
    type TestAccount,
} from './support/app'
import { payWithTestCard } from './support/stripe'

/**
 * Donates through the real flow: the donate page, Stripe's hosted Checkout in test mode, the redirect
 * back, and the Stripe webhook that records the donation. The redirect itself grants nothing, so each
 * test waits until the webhook has been processed.
 */
const test = base.extend<{ donor: TestAccount, stayOnTestSites: void }>({
    donor: async ({}, use) => {
        const account = createAccount()
        await use(account)
        deleteStripeCustomer(account)
    },

    /**
     * Some legacy paths (e.g. /login) redirect to the production site. If the page ever lands anywhere
     * but the local app or Stripe Checkout, it is closed before the test can type into it.
     */
    stayOnTestSites: [async ({ page, baseURL }, use) => {
        const allowedHosts = [new URL(baseURL!).host, 'checkout.stripe.com']
        let strayUrl: string | null = null
        page.on('framenavigated', frame => {
            const url = new URL(frame.url())
            if (frame === page.mainFrame() && url.protocol.startsWith('http') && !allowedHosts.includes(url.host)) {
                strayUrl = frame.url()
                void page.close()
            }
        })

        await use()

        expect(strayUrl, 'The test navigated away from the local app and Stripe Checkout').toBeNull()
    }, { auto: true }],
})

/** How long Stripe may take to deliver the webhook through stripe-cli, plus the queued fulfilment. */
const WEBHOOK_TIMEOUT_MS = 90_000

/**
 * Logs in through the login form. Every test's browser shares one IP, which the login rate limit (6 a minute)
 * can catch when the suite is rerun quickly, so a throttled attempt is retried once the limit resets.
 */
async function logIn(page: Page, account: TestAccount): Promise<void> {
    const loginUrl = new URL('/auth/login', test.info().project.use.baseURL).href

    for (let attempt = 1; attempt <= 2; attempt++) {
        await page.goto(loginUrl)
        await expect(page).toHaveURL(loginUrl)
        await page.locator('input[name="email"]').fill(account.email)
        await page.locator('input[name="password"]').fill(account.password)
        const [response] = await Promise.all([
            page.waitForResponse(response => response.request().method() === 'POST' && new URL(response.url()).pathname === '/auth/login'),
            page.getByRole('button', { name: 'Sign In' }).click(),
        ])
        if (response.status() !== 429) {
            break
        }
        const retryAfterSeconds = Number(await response.headerValue('retry-after') ?? 60)
        await page.waitForTimeout((retryAfterSeconds + 1) * 1000)
    }

    await expect(page, 'Login did not succeed').not.toHaveURL(url => url.pathname === '/auth/login')
}

/**
 * Opens the donation dialog for a tier, as named on the donate page.
 *
 * @param dialogTitle The dialog's title, which is the tier's name unless the visitor must log in first
 */
async function chooseTier(page: Page, tierName: string, dialogTitle = tierName) {
    await page.goto('/donate')
    await page.getByRole('button', { name: `Choose ${tierName}` }).click()

    const dialog = page.getByRole('dialog', { name: dialogTitle })
    await expect(dialog).toBeVisible()

    return dialog
}

async function expectThankYouPage(page: Page): Promise<void> {
    await page.waitForURL('**/donate/success', { timeout: 60_000 })
    await expect(page.getByRole('heading', { name: 'Thank You!' })).toBeVisible()
}

/**
 * Waits for the Stripe webhook to have turned the payment into a donation, then returns what was recorded.
 *
 * @param expectedDonations How many donations the account should then have, including any it started with
 */
async function waitForRecordedDonation(account: TestAccount, expectedDonations = 1): Promise<DonationState> {
    await expect.poll(() => donationState(account).donations.length, {
        message: `No donation was recorded for account ${account.id}. Is stripe-cli forwarding webhooks (\`just test-e2e\` starts it), `
            + 'does STRIPE_WEBHOOK_SECRET match its signing secret, and are the queue workers running?',
        timeout: WEBHOOK_TIMEOUT_MS,
        intervals: [2_000],
    }).toBe(expectedDonations)

    return donationState(account)
}

/** Perks run for whole months; a day either side allows for the time taken to pay. */
function expectMonthsAfter(expiresAt: string | null, from: Date, months: number): void {
    const expected = new Date(from)
    expected.setUTCMonth(expected.getUTCMonth() + months)
    const differenceInMs = Math.abs(new Date(expiresAt ?? 0).getTime() - expected.getTime())

    expect(differenceInMs, `perk expiry ${expiresAt}, expected about ${expected.toISOString()}`).toBeLessThan(24 * 60 * 60 * 1000)
}

/**
 * The donation's row in the Recent Supporters list on the donate page. An anonymous row doesn't name its donor,
 * so it is found by when the donation was made and what it paid.
 */
async function supportersRow(page: Page, donation: DonationState['donations'][number], paidAmount: string) {
    await page.goto('/donate')
    const supporters = page.getByRole('region', { name: 'Recent Supporters' })

    return supporters.getByRole('row')
        .filter({ has: page.locator(`time[datetime="${donation.created_at}"]`) })
        .filter({ hasText: paidAmount })
}

test('a one-off donation buys the chosen number of months and names a public donor', async ({ page, donor }) => {
    await logIn(page, donor)
    const dialog = await chooseTier(page, 'Copper Tier')
    await dialog.getByText('One-time payment').click()
    await dialog.getByRole('button', { name: '3 mo' }).click()
    await dialog.getByRole('button', { name: 'Add a month' }).click()
    await expect(dialog.getByRole('spinbutton', { name: 'Number of months' })).toHaveValue('4')
    await expect(dialog.getByRole('checkbox', { name: /Show my donation publicly/ })).toBeChecked()
    await dialog.getByRole('button', { name: 'Continue to secure checkout' }).click()

    await page.waitForURL(/^https:\/\/checkout\.stripe\.com\//)
    await expect(page.getByText('Qty 4')).toBeVisible()
    await payWithTestCard(page)

    await expectThankYouPage(page)
    const state = await waitForRecordedDonation(donor)
    // The copper one-off price is A$3.00 a month in Stripe test mode
    expect(state.donations).toEqual([expect.objectContaining({ amount: 1200, is_public: true })])
    expect(state.perks).toEqual([expect.objectContaining({ tier: 'copper', is_active: true })])
    expectMonthsAfter(state.perks[0].expires_at, new Date(), 4)
    expect(state.is_donor).toBe(true)
    expect(activeStripeSubscriptionPrices(donor)).toEqual([])

    const row = await supportersRow(page, state.donations[0], 'A$12.00')
    await expect(row).toContainText(donor.username)

    await page.goto('/account/donations')
    await expect(page.getByRole('row', { name: /Copper\s+Active/ })).toBeVisible()
})

test('a monthly subscription is recorded from its first invoice and lists a private donor as anonymous', async ({ page, donor }) => {
    await logIn(page, donor)
    const dialog = await chooseTier(page, 'Iron Tier')
    await expect(dialog.getByRole('radio', { name: /Monthly subscription/ })).toBeChecked()
    await dialog.getByText('Show my donation publicly').click()
    await expect(dialog.getByRole('checkbox', { name: /Show my donation publicly/ })).not.toBeChecked()
    await dialog.getByRole('button', { name: 'Continue to secure checkout' }).click()

    await payWithTestCard(page)

    await expectThankYouPage(page)
    const state = await waitForRecordedDonation(donor)
    // The iron subscription price is A$5.00 a month in Stripe test mode
    expect(state.donations).toEqual([expect.objectContaining({ amount: 500, is_public: false })])
    expect(state.perks).toEqual([expect.objectContaining({ tier: 'iron', is_active: true })])
    expectMonthsAfter(state.perks[0].expires_at, new Date(), 1)
    expect(state.is_donor).toBe(true)
    expect(activeStripeSubscriptionPrices(donor)).toHaveLength(1)

    const row = await supportersRow(page, state.donations[0], 'A$5.00')
    await expect(row).toContainText('Anonymous')
    // The navbar names the logged-in donor, so only the list itself must not
    await expect(page.getByRole('region', { name: 'Recent Supporters' })).not.toContainText(donor.username)

    await page.goto('/account/donations')
    await expect(page.getByRole('row', { name: /Iron\s+Active/ })).toBeVisible()
})

test('a one-off donation adds its months to the end of a perk the donor already has', async ({ page, donor }) => {
    const currentPerkExpiry = grantActivePerk(donor, 'diamond', 2)

    await logIn(page, donor)
    const dialog = await chooseTier(page, 'Diamond Tier')
    await dialog.getByText('One-time payment').click()
    await dialog.getByRole('spinbutton', { name: 'Number of months' }).fill('2')
    await dialog.getByRole('button', { name: 'Continue to secure checkout' }).click()

    await page.waitForURL(/^https:\/\/checkout\.stripe\.com\//)
    await expect(page.getByText('Qty 2')).toBeVisible()
    await payWithTestCard(page)

    await expectThankYouPage(page)
    const state = await waitForRecordedDonation(donor, 2)
    // The diamond one-off price is A$15.00 a month in Stripe test mode
    expect(state.donations).toContainEqual(expect.objectContaining({ amount: 3000 }))
    expect(state.perks).toEqual([expect.objectContaining({ tier: 'diamond', is_active: true })])
    expectMonthsAfter(state.perks[0].expires_at, new Date(currentPerkExpiry), 2)
})

test('leaving Stripe Checkout without paying returns to the donate page and records nothing', async ({ page, donor }) => {
    await logIn(page, donor)
    const dialog = await chooseTier(page, 'Copper Tier')
    await dialog.getByRole('button', { name: 'Continue to secure checkout' }).click()
    await page.waitForURL(/^https:\/\/checkout\.stripe\.com\//)

    await page.getByRole('link', { name: 'Back to Project City Build' }).click()

    await page.waitForURL(url => url.pathname === '/donate')
    await expect(page.getByRole('button', { name: 'Choose Copper Tier' })).toBeEnabled()
    expect(donationState(donor)).toEqual({ is_donor: false, donations: [], perks: [] })
})

test('a visitor who is not logged in is asked to log in before donating', async ({ page }) => {
    const dialog = await chooseTier(page, 'Copper Tier', 'Log in to donate')
    await expect(dialog.getByRole('button', { name: 'Continue to secure checkout' })).toHaveCount(0)

    await dialog.getByRole('link', { name: 'Log in' }).click()

    await expect(page).toHaveURL(url => url.pathname === '/auth/login')
})
