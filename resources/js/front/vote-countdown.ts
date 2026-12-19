const MINUTE_MS = 60_000
const SECOND_MS = 1_000

const pluralise = (count: number, unit: string): string => `${count} ${unit}${count === 1 ? '' : 's'}`

const parseEndsAt = (value: string | undefined): number | null => {
    const endsAt = Date.parse(value ?? '')

    if (Number.isNaN(endsAt)) {
        console.error('The vote countdown has an invalid end date.', value)

        return null
    }

    return endsAt
}

/**
 * Text countdowns, e.g. "11 days, 4 hours, 12 minutes"
 */
const textCountdowns = document.querySelectorAll<HTMLElement>('[data-vote-countdown]')

const formatRemaining = (milliseconds: number): string => {
    const totalMinutes = Math.max(0, Math.floor(milliseconds / MINUTE_MS))
    const days = Math.floor(totalMinutes / (60 * 24))
    const hours = Math.floor((totalMinutes % (60 * 24)) / 60)
    const minutes = totalMinutes % 60

    return `${pluralise(days, 'day')}, ${pluralise(hours, 'hour')}, ${pluralise(minutes, 'minute')}`
}

if (textCountdowns.length > 0) {
    const updateTextCountdowns = (): void => {
        textCountdowns.forEach(element => {
            const endsAt = parseEndsAt(element.dataset.voteCountdown)

            if (endsAt !== null) {
                element.textContent = formatRemaining(endsAt - Date.now())
            }
        })
    }

    updateTextCountdowns()
    window.setInterval(updateTextCountdowns, 30_000)
}

/**
 * Clock countdowns with a tile per unit, ticking every second
 */
type ClockUnit = 'days' | 'hours' | 'minutes' | 'seconds'

const TICK_CLASS = 'vote-clock__value--tick'

const clockUnitsFor = (milliseconds: number): Record<ClockUnit, string> => {
    const totalSeconds = Math.max(0, Math.floor(milliseconds / SECOND_MS))
    const pad = (value: number): string => String(value).padStart(2, '0')

    return {
        days: pad(Math.floor(totalSeconds / 86_400)),
        hours: pad(Math.floor((totalSeconds % 86_400) / 3_600)),
        minutes: pad(Math.floor((totalSeconds % 3_600) / 60)),
        seconds: pad(totalSeconds % 60),
    }
}

document.querySelectorAll<HTMLElement>('[data-vote-clock]').forEach(clock => {
    const endsAt = parseEndsAt(clock.dataset.voteClock)

    if (endsAt === null) {
        return
    }

    const unitElements = clock.querySelectorAll<HTMLElement>('[data-vote-clock-unit]')

    const render = (): number => {
        const remaining = endsAt - Date.now()
        const units = clockUnitsFor(remaining)

        unitElements.forEach(element => {
            const value = units[element.dataset.voteClockUnit as ClockUnit]

            if (value === undefined || element.textContent === value) {
                return
            }

            element.textContent = value

            // Restart the tick animation, even if the previous one has not finished
            element.classList.remove(TICK_CLASS)
            void element.offsetWidth
            element.classList.add(TICK_CLASS)
        })

        return remaining
    }

    const tick = (): void => {
        const remaining = render()

        if (remaining <= 0) {
            return
        }

        // Schedule the next update on the next whole second, so the clock doesn't drift
        window.setTimeout(tick, (remaining % SECOND_MS) || SECOND_MS)
    }

    tick()
})
