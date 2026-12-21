/**
 * Checks the recipient of a mail while it is typed, so that a name of a player that
 * never joined shows before the whole message is written. The server checks the
 * name again when the mail is sent.
 *
 * - `data-mail-recipient-lookup="<url>"`: on the recipient input, the endpoint
 *   that finds a player by name.
 * - `data-mail-recipient-status`: the element in the same form field that shows
 *   the result.
 */

interface RecipientLookupResult {
    found: boolean,
    alias: string | null,
    message: string | null,
}

type LookupState = 'checking' | 'found' | 'not-found'

const LOOKUP_DELAY_MS = 400

const stateClasses: Record<LookupState, string> = {
    'checking': 'text-gray-400',
    'found': 'text-green-300',
    'not-found': 'text-red-300',
}

document.querySelectorAll<HTMLInputElement>('[data-mail-recipient-lookup]').forEach(input => {
    const endpoint = input.dataset.mailRecipientLookup
    const field = input.closest('.form-field')
    const status = field?.querySelector<HTMLElement>('[data-mail-recipient-status]')

    if (!endpoint || !status) {
        console.error('The mail recipient lookup is missing its endpoint or status element.', input)

        return
    }

    let lookupTimer: number | undefined
    let activeRequest: AbortController | null = null

    function showStatus(state: LookupState, message: string): void {
        status!.textContent = message
        status!.classList.remove(...Object.values(stateClasses))
        status!.classList.add(stateClasses[state])
        status!.hidden = false

        if (state === 'not-found') {
            input.setAttribute('aria-invalid', 'true')
        } else {
            input.removeAttribute('aria-invalid')
        }
    }

    function clearStatus(): void {
        status!.textContent = ''
        status!.hidden = true
        input.removeAttribute('aria-invalid')
    }

    /**
     * The error from the last submit no longer applies once the name changes.
     */
    function hideServerError(): void {
        field?.querySelector<HTMLElement>('.form-field__error')?.remove()
    }

    async function lookUp(name: string): Promise<void> {
        activeRequest?.abort()
        const request = new AbortController()
        activeRequest = request

        const url = new URL(endpoint!, window.location.origin)
        url.searchParams.set('name', name)

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: request.signal,
            })

            if (!response.ok) {
                throw new Error(`The recipient lookup failed with status ${response.status}.`)
            }

            const result = await response.json() as RecipientLookupResult

            if (result.found) {
                showStatus('found', 'Player found')
            } else {
                showStatus('not-found', result.message ?? 'No player with this name has joined the server.')
            }
        } catch (error) {
            if (request.signal.aborted) {
                return
            }

            // The server checks the name on submit, so a failed lookup does not block the form.
            console.error('Unable to check the mail recipient.', error)
            clearStatus()
        } finally {
            if (activeRequest === request) {
                activeRequest = null
            }
        }
    }

    input.addEventListener('input', () => {
        window.clearTimeout(lookupTimer)
        activeRequest?.abort()
        hideServerError()

        const name = input.value.trim()

        if (name === '') {
            clearStatus()

            return
        }

        showStatus('checking', 'Checking name…')
        lookupTimer = window.setTimeout(() => void lookUp(name), LOOKUP_DELAY_MS)
    })

    const hasServerError = field?.querySelector('.form-field__error') !== null

    if (input.value.trim() !== '' && !hasServerError) {
        void lookUp(input.value.trim())
    }
})
