import { expect } from '@playwright/test'

/** The local mail catcher that the app sends to. */
const MAILPIT_URL = process.env.MAILPIT_URL ?? 'http://mailpit:8025'

const ACTIVATION_LINK = /https?:\/\/[^\s()<>\]]+\/auth\/activate\/verify\/[^\s()<>\]]+/

async function mailpit<T>(path: string): Promise<T> {
    const response = await fetch(`${MAILPIT_URL}/api/v1/${path}`)
    expect(response.ok, `Mailpit answered ${response.status} to ${path}`).toBe(true)

    return await response.json() as T
}

async function activationLinks(email: string): Promise<string[]> {
    const { messages } = await mailpit<{ messages: { ID: string }[] }>(`search?query=${encodeURIComponent(`to:${email}`)}`)
    const bodies = await Promise.all(messages.map(({ ID }) => mailpit<{ Text: string }>(`message/${ID}`)))

    return bodies.flatMap(({ Text }) => Text.match(ACTIVATION_LINK)?.[0] ?? [])
}

/**
 * Waits for an activation email to the address, and returns its link.
 *
 * @param previousLinks Links already seen, to wait for a newer one
 */
export async function waitForActivationLink(email: string, previousLinks: string[] = []): Promise<string> {
    let link: string | undefined
    await expect.poll(async () => {
        link = (await activationLinks(email)).find(found => !previousLinks.includes(found))
        return link !== undefined
    }, {
        message: `No activation email reached ${email}. Are Mailpit and the queue workers running?`,
        timeout: 60_000,
    }).toBe(true)

    return link!
}
