import { expect } from '@playwright/test'

/** The local mail catcher that the app sends to. */
const MAILPIT_URL = process.env.MAILPIT_URL ?? 'http://mailpit:8025'

/** The plain text of every email to the address, newest first. */
async function mailTexts(email: string): Promise<string[]> {
    const { messages } = await mailpit<{ messages: { ID: string }[] }>(`search?query=${encodeURIComponent(`to:${email}`)}`)
    const bodies = await Promise.all(messages.map(({ ID }) => mailpit<{ Text: string }>(`message/${ID}`)))

    return bodies.map(({ Text }) => Text.replaceAll('&amp;', '&'))
}

async function mailpit<T>(path: string): Promise<T> {
    const response = await fetch(`${MAILPIT_URL}/api/v1/${path}`)
    expect(response.ok, `Mailpit answered ${response.status} to ${path}`).toBe(true)

    return await response.json() as T
}

/**
 * Waits for an email to the address that holds a match of the pattern, and returns the match, or its first
 * group if the pattern has one.
 *
 * @param previous Matches already seen, to wait for a newer one
 */
export async function waitForMail(email: string, pattern: RegExp, previous: string[] = []): Promise<string> {
    let found: string | undefined
    await expect.poll(async () => {
        found = (await mailTexts(email))
            .flatMap(text => {
                const match = text.match(pattern)
                return match ? [match[1] ?? match[0]] : []
            })
            .find(match => !previous.includes(match))
        return found !== undefined
    }, {
        message: `No email matching ${pattern} reached ${email}. Are Mailpit and the queue workers running?`,
        timeout: 60_000,
    }).toBe(true)

    return found!
}

/** How many emails have reached the address. */
export async function mailCount(email: string): Promise<number> {
    return (await mailTexts(email)).length
}

/** A link to a path of the app, as written out in an email. */
function linkTo(path: string): RegExp {
    return new RegExp(`https?://[^\\s()<>\\]]+${path}[^\\s()<>\\]]*`)
}

export function waitForActivationLink(email: string, previousLinks: string[] = []): Promise<string> {
    return waitForMail(email, linkTo('/auth/activate/verify/'), previousLinks)
}

export function waitForPasswordResetLink(email: string): Promise<string> {
    return waitForMail(email, linkTo('/auth/password-reset/edit\\?'))
}

export function waitForEmailChangeLink(email: string, previousLinks: string[] = []): Promise<string> {
    return waitForMail(email, linkTo('/account/settings/email/update\\?'), previousLinks)
}
