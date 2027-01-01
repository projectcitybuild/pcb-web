import { openFrontPage } from '../../support/front'
import { expect, test } from '../../support/test'

test.use({ viewport: { width: 1280, height: 800 } })

test('menus open on hover and close when the pointer leaves', async ({ page }) => {
    await openFrontPage(page, 'home')

    await page.getByRole('button', { name: 'New here?' }).hover()
    await expect(page.getByRole('link', { name: 'Join the server' })).toBeVisible()

    await page.getByRole('button', { name: 'Help' }).hover()
    await expect(page.getByRole('link', { name: 'Appeal a Ban' }).first()).toBeVisible()
    await expect(page.getByRole('link', { name: 'Join the server' })).toBeHidden()

    await page.mouse.move(200, 700)
    await expect(page.getByRole('button', { name: 'Help' })).toHaveAttribute('aria-expanded', 'false')
})

test('a clicked menu stays open until the page is clicked', async ({ page }) => {
    await openFrontPage(page, 'home')
    const toggle = page.getByRole('button', { name: 'Players', exact: true })

    await toggle.click()
    await page.mouse.move(200, 700)
    await page.waitForTimeout(500) // Longer than the delay before a hovered menu closes
    await expect(toggle).toHaveAttribute('aria-expanded', 'true')

    await page.mouse.click(200, 700)
    await expect(toggle).toHaveAttribute('aria-expanded', 'false')
})

test('menus work with only a keyboard', async ({ page }) => {
    await openFrontPage(page, 'home')
    const toggle = page.getByRole('button', { name: 'New here?' })

    await toggle.focus()
    await page.keyboard.press('Enter')
    await page.keyboard.press('Tab')
    await expect(page.getByRole('link', { name: 'Join the server' })).toBeFocused()

    await page.keyboard.press('Escape')
    await expect(toggle).toBeFocused()
    await expect(toggle).toHaveAttribute('aria-expanded', 'false')
})

test('links next to the menus are not menus', async ({ page }) => {
    await openFrontPage(page, 'home')
    const toggle = page.getByRole('button', { name: 'Help' })

    await toggle.click()
    await page.getByRole('navigation', { name: 'Main' }).getByRole('link', { name: 'Donate' }).hover()

    await expect(toggle).toHaveAttribute('aria-expanded', 'false')
})
