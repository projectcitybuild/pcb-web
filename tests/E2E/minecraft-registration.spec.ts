import { expect } from '@playwright/test'
import { randomBytes, randomUUID } from 'node:crypto'
import { accountState, createServerToken, deleteServerToken, type ServerToken } from './support/app'
import { expectPath, submitLogin, test as base } from './support/auth'
import { waitForMail, waitForPasswordResetLink } from './support/mail'
import { callServerApi } from './support/server-api'

/**
 * Registers from inside Minecraft: the game server asks for a code to be emailed, the player types it in-game,
 * and then sets a password on the website.
 */
const test = base.extend<{ gameServer: ServerToken }>({
    gameServer: async ({}, use) => {
        const serverToken = createServerToken()
        await use(serverToken)
        deleteServerToken(serverToken)
    },
})

const NEW_PASSWORD = 'e2e-Mc8!rtY3#wLp6'

function newPlayer() {
    const uniqueSuffix = randomBytes(5).toString('hex')

    return {
        uuid: randomUUID(),
        alias: `e2e_${uniqueSuffix}`,
        email: `e2e-${uniqueSuffix}@example.com`,
    }
}

/** The code is the only line of its email made of six capitals and digits. */
const REGISTRATION_CODE = /^\W*([A-Z0-9]{6})\W*$/m

test('a player registers in-game, then sets a password and sees their linked account', async ({ page, baseURL, gameServer }) => {
    const player = newPlayer()

    expect(await callServerApi(baseURL!, gameServer, 'POST', '/v3/registrations', player)).toBe(200)
    const code = await waitForMail(player.email, REGISTRATION_CODE)
    expect(accountState(player.email)).toMatchObject({ exists: false })

    expect(await callServerApi(baseURL!, gameServer, 'POST', '/v3/registrations/verify', { uuid: player.uuid, code })).toBe(200)
    expect(accountState(player.email)).toMatchObject({ exists: true, activated: true })
    await waitForMail(player.email, /account has been created|Welcome to Project City Build/)

    await page.goto('/auth/password-reset')
    await page.getByPlaceholder('Enter your email address').fill(player.email)
    await page.getByRole('button', { name: 'Send Reset Link' }).click()
    await page.goto(await waitForPasswordResetLink(player.email))
    await page.getByPlaceholder('Enter a new password').fill(NEW_PASSWORD)
    await page.getByPlaceholder('Enter the new password again').fill(NEW_PASSWORD)
    await page.getByRole('button', { name: 'Update Password' }).click()
    await expectPath(page, '/auth/login')
    await submitLogin(page, player.email, NEW_PASSWORD)

    await expectPath(page, '/account')
    await expect(page.getByRole('heading', { name: player.alias, level: 3 })).toBeVisible()
})

test('a wrong code creates no account', async ({ baseURL, gameServer }) => {
    const player = newPlayer()
    expect(await callServerApi(baseURL!, gameServer, 'POST', '/v3/registrations', player)).toBe(200)
    const code = await waitForMail(player.email, REGISTRATION_CODE)

    const wrongCode = code === 'AAAAAA' ? 'BBBBBB' : 'AAAAAA'
    expect(await callServerApi(baseURL!, gameServer, 'POST', '/v3/registrations/verify', { uuid: player.uuid, code: wrongCode })).toBe(404)

    expect(accountState(player.email)).toMatchObject({ exists: false })
})
