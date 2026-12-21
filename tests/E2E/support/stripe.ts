import { expect, type Frame, type Page } from '@playwright/test'

/** Stripe's test card that always succeeds without authentication. */
const SUCCESSFUL_TEST_CARD = '4242 4242 4242 4242'

const CARD_NUMBER_INPUT = '#payment-numberInput'

/**
 * Stripe's hosted Checkout renders its payment form in an iframe whose attributes aren't stable,
 * so the frame is found by the card number field it holds.
 */
async function paymentFormFrame(page: Page): Promise<Frame> {
    let formFrame: Frame | undefined
    await expect.poll(async () => {
        for (const frame of page.frames()) {
            if (await frame.locator(CARD_NUMBER_INPUT).count() > 0) {
                formFrame = frame
                return true
            }
        }
        return false
    }, { message: 'Stripe Checkout did not show a card form', timeout: 30_000 }).toBe(true)

    return formFrame!
}

/**
 * Pays on Stripe's hosted Checkout page with a test card.
 *
 * The donor's email is already known to Stripe (it is the account's customer), so only the card
 * and billing details are filled in.
 */
export async function payWithTestCard(page: Page): Promise<void> {
    await page.waitForURL(/^https:\/\/checkout\.stripe\.com\//)
    const form = await paymentFormFrame(page)

    await form.locator(CARD_NUMBER_INPUT).fill(SUCCESSFUL_TEST_CARD)
    await form.locator('#payment-expiryInput').fill('12 / 34')
    await form.locator('#payment-cvcInput').fill('123')
    await form.locator('#payment-nameInput').fill('E2E Donor')
    await form.locator('#payment-countryInput').selectOption('AU')

    await form.getByTestId('payment-form-submit-button').click()
}
