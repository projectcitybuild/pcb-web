import { expect, type APIRequestContext, type Page } from '@playwright/test'
import { createHash, createPublicKey, randomBytes, verify } from 'node:crypto'
import { createAccount, createOAuthClient, deleteOAuthClient, type OAuthClient, type TestAccount } from './support/app'
import { expectPath, logIn, test as base } from './support/auth'

/**
 * Signs in to another app with a Project City Build account, playing that app's part: it sends the browser to
 * authorize, then exchanges the code it gets back for tokens.
 */

/** Where the other app is sent back to. It needn't exist; only its address is read. */
const CALLBACK_PATH = '/e2e-oidc-callback'

const test = base.extend<{ trusted: boolean, client: OAuthClient }>({
    trusted: [false, { option: true }],
    client: async ({ baseURL, trusted }, use) => {
        const client = createOAuthClient(new URL(CALLBACK_PATH, baseURL).href, { trusted })
        await use(client)
        deleteOAuthClient(client)
    },
})

interface Authorization {
    url: string,
    state: string,
    nonce: string,
    verifier: string,
    redirectUri: string,
}

function authorization(baseURL: string, client: OAuthClient, parameters: Record<string, string> = {}): Authorization {
    const [state, nonce, verifier] = [16, 16, 48].map(bytes => randomBytes(bytes).toString('base64url'))
    const redirectUri = new URL(CALLBACK_PATH, baseURL).href
    const query = new URLSearchParams({
        client_id: client.id,
        redirect_uri: redirectUri,
        response_type: 'code',
        scope: 'openid profile email',
        state,
        nonce,
        code_challenge: createHash('sha256').update(verifier).digest('base64url'),
        code_challenge_method: 'S256',
        ...parameters,
    })

    return { url: `/oauth/authorize?${query}`, state, nonce, verifier, redirectUri }
}

async function returnedToApp(page: Page): Promise<URLSearchParams> {
    await expectPath(page, CALLBACK_PATH)

    return new URL(page.url()).searchParams
}

function decodePart(part: string) {
    return JSON.parse(Buffer.from(part, 'base64url').toString())
}

/** Exchanges the code as the app's server would, and checks that the tokens identify the account. */
async function expectSignedInAs(
    request: APIRequestContext,
    account: TestAccount,
    client: OAuthClient,
    sent: Authorization,
    returned: URLSearchParams,
): Promise<void> {
    expect(returned.get('state')).toBe(sent.state)

    const tokenResponse = await request.post('/oauth/token', {
        form: {
            grant_type: 'authorization_code',
            client_id: client.id,
            client_secret: client.secret,
            redirect_uri: sent.redirectUri,
            code_verifier: sent.verifier,
            code: returned.get('code')!,
        },
    })
    expect(tokenResponse.status(), await tokenResponse.text()).toBe(200)
    const tokens = await tokenResponse.json()

    const [header, payload, signature] = tokens.id_token.split('.')
    const { keys } = await (await request.get('/.well-known/jwks.json')).json()
    const key = keys.find((jwk: { kid: string }) => jwk.kid === decodePart(header).kid)
    expect(key, 'The ID token is signed with a published key').toBeDefined()
    expect(verify('RSA-SHA256', Buffer.from(`${header}.${payload}`), createPublicKey({ key, format: 'jwk' }), Buffer.from(signature, 'base64url'))).toBe(true)

    const discovery = await (await request.get('/.well-known/openid-configuration')).json()
    const claims = decodePart(payload)
    expect(claims).toMatchObject({ iss: discovery.issuer, sub: String(account.id), nonce: sent.nonce })
    expect([claims.aud].flat()).toContain(client.id)

    const userInfo = await request.get('/oauth/userinfo', { headers: { authorization: `Bearer ${tokens.access_token}` } })
    expect(await userInfo.json()).toMatchObject({ sub: String(account.id), email: account.email })
}

test('a visitor logs in, approves the app and is signed in to it', async ({ page, baseURL, client, request }) => {
    const account = createAccount()
    const sent = authorization(baseURL!, client)

    await page.goto(sent.url)
    // A visitor signs in on a form of the flow's own, rather than the usual login page
    await expectPath(page, '/auth/oidc/reauth')
    await page.getByLabel('Email').fill(account.email)
    await page.getByLabel('Password').fill(account.password)
    await page.getByRole('button', { name: 'Continue' }).click()
    await expect(page.getByText('E2E Wiki')).toBeVisible()
    await page.getByRole('button', { name: 'Authorize' }).click()

    await expectSignedInAs(request, account, client, sent, await returnedToApp(page))
})

test('denying the app sends back an error and no code', async ({ page, baseURL, client }) => {
    await logIn(page, createAccount())
    const sent = authorization(baseURL!, client)
    await page.goto(sent.url)

    await page.getByRole('button', { name: 'Deny' }).click()

    const returned = await returnedToApp(page)
    expect(returned.get('error')).toBe('access_denied')
    expect(returned.get('code')).toBeNull()
})

test.describe('a trusted app', () => {
    test.use({ trusted: true })

    test('is signed in to without asking for approval', async ({ page, baseURL, client, request }) => {
        const account = createAccount()
        await logIn(page, account)
        const sent = authorization(baseURL!, client)

        await page.goto(sent.url)

        await expectSignedInAs(request, account, client, sent, await returnedToApp(page))
    })

    test('can make a logged-in member enter their password again', async ({ page, baseURL, client, request }) => {
        const account = createAccount()
        await logIn(page, account)
        const sent = authorization(baseURL!, client, { prompt: 'login' })

        await page.goto(sent.url)
        await expectPath(page, '/auth/oidc/reauth')
        await page.getByLabel('Password').fill('not-the-password')
        await page.getByRole('button', { name: 'Continue' }).click()
        await expect(page.getByText('Email or password is incorrect.', { exact: true })).toBeVisible()

        await page.getByLabel('Password').fill(account.password)
        await page.getByRole('button', { name: 'Continue' }).click()

        await expectSignedInAs(request, account, client, sent, await returnedToApp(page))
    })
})
