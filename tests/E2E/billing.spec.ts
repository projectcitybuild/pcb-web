import { expect } from '@playwright/test'
import {
    createAccount,
    deleteStripeCustomer,
    donationState,
    stripeSubscriptions,
    subscribe,
    type TestAccount,
} from './support/app'
import { expectPath, logIn, test as base } from './support/auth'

/**
 * Cancels a subscription in Stripe's hosted billing portal, in test mode. The perks already paid for must
 * stay until they run out.
 */
const test = base.extend<{ subscriber: TestAccount }>({
    subscriber: async ({}, use) => {
        const account = createAccount()
        await use(account)
        deleteStripeCustomer(account)
    },
})

test.use({ allowedHosts: ['billing.stripe.com'] })

test('a cancelled subscription keeps its perks until they expire', async ({ page, subscriber }) => {
    subscribe(subscriber, 'copper')
    // The first payment reaches the app through stripe-cli, as in the donation tests
    await expect.poll(() => donationState(subscriber).perks.length, {
        message: 'No perk was granted. Is stripe-cli forwarding webhooks, and are the queue workers running?',
        timeout: 90_000,
        intervals: [2_000],
    }).toBe(1)
    const perksBefore = donationState(subscriber).perks

    await logIn(page, subscriber)
    await page.goto('/account/settings')
    await page.getByRole('link', { name: 'Payment methods' }).click()
    await page.waitForURL(/^https:\/\/billing\.stripe\.com\//)
    await page.getByRole('link', { name: /Copper Tier/ }).click()
    await page.getByRole('link', { name: 'Cancel plan' }).click()
    await page.getByRole('button', { name: /Cancel (plan|subscription)/ }).click()

    await expect.poll(() => stripeSubscriptions(subscriber), { timeout: 30_000 })
        .toEqual([{ status: 'active', is_ending: true }])

    await page.getByRole('link', { name: /Return to Project City Build/ }).click()
    await expectPath(page, '/account')
    await page.goto('/account/donations')
    await expect(page.getByRole('row', { name: /Copper\s+Active/ })).toBeVisible()
    expect(donationState(subscriber).perks).toEqual(perksBefore)
})
