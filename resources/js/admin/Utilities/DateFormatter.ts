import { format as formatWithPattern, formatDistance } from 'date-fns'

/**
 * Date and time formatting for the admin panel. See .ai/guidelines/admin-dates.md.
 *
 * - An exact moment:        formatDateTime → "19 Dec 2026, 10:34 PM"
 * - A calendar day:         formatDate     → "19 Dec 2026"
 * - A time of the week:     formatWeekdayTime → "Mon 10:34 PM"
 * - Time from now:          formatRelative → "3 days ago", "in 2 hours"
 * - A length of time:       distance / formatDuration → "4 days"
 *
 * In templates, prefer the components, which also render a <time> element:
 * <DateTime> on detail pages and <RelativeTime> in tables, lists and feeds.
 */

export const DATE_PATTERN = 'd MMM yyyy'
export const DATE_TIME_PATTERN = 'd MMM yyyy, h:mm a'

type DateInput = string | Date | null | undefined

function toDate(value: DateInput): Date | null {
    if (!value) {
        return null
    }

    const date = value instanceof Date ? value : new Date(value)

    return Number.isNaN(date.getTime()) ? null : date
}

export const formatDateTime = (value: DateInput): string | null => {
    const date = toDate(value)

    return date ? formatWithPattern(date, DATE_TIME_PATTERN) : null
}

export const formatDate = (value: DateInput): string | null => {
    const date = toDate(value)

    return date ? formatWithPattern(date, DATE_PATTERN) : null
}

/** A moment that repeats every week, e.g. "Mon 10:34 PM". */
export const formatWeekdayTime = (value: DateInput): string | null => {
    const date = toDate(value)

    return date ? formatWithPattern(date, 'EEE h:mm a') : null
}

export const formatRelative = (value: DateInput): string | null => {
    const date = toDate(value)

    return date ? formatDistance(date, new Date(), { addSuffix: true }) : null
}

/** The length of time between two moments, e.g. "4 days". Without an end, measures until now. */
export const distance = (start: DateInput, end?: DateInput): string | null => {
    const startDate = toDate(start)
    const endDate = end === undefined ? new Date() : toDate(end)

    return startDate && endDate ? formatDistance(startDate, endDate) : null
}

export const formatDuration = (seconds: number): string => {
    let remainingSeconds = Math.max(0, Math.floor(seconds))
    const units = [
        { label: 'day', seconds: 86400 },
        { label: 'hour', seconds: 3600 },
        { label: 'minute', seconds: 60 },
        { label: 'second', seconds: 1 },
    ]
    const parts: string[] = []

    for (const unit of units) {
        const count = Math.floor(remainingSeconds / unit.seconds)
        remainingSeconds %= unit.seconds

        if (count > 0) {
            parts.push(`${count} ${unit.label}${count === 1 ? '' : 's'}`)
        }
    }

    return parts.join(', ') || '0 seconds'
}

/** A length of time in one unit, so that values in a chart compare at a glance, e.g. "45 min" or "1,204 hours". */
export const formatPlayTime = (seconds: number): string => {
    if (seconds < 60) {
        return `${seconds} sec`
    }

    if (seconds < 3600) {
        return `${Math.round(seconds / 60)} min`
    }

    const hours = seconds / 3600

    return `${hours.toLocaleString(undefined, { maximumFractionDigits: hours < 10 ? 1 : 0 })} hours`
}
