const dayInMilliseconds = 86_400_000

/** A UTC calendar day as yyyy-MM-dd, because the server counts days in UTC. */
export function utcDay(daysAgo: number): string {
    return new Date(Date.now() - daysAgo * dayInMilliseconds).toISOString().slice(0, 10)
}

/** The number of days in a range that includes both days. */
export function dayCount(from: string, to: string): number {
    return Math.round((Date.parse(to) - Date.parse(from)) / dayInMilliseconds) + 1
}
