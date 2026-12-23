/** How a figure moved against the previous period, formatted for a StatTile. */
export type PeriodComparison = { change: string | null; direction: 'up' | 'down' | 'flat' }

function direction(difference: number): PeriodComparison['direction'] {
    return difference > 0 ? 'up' : difference < 0 ? 'down' : 'flat'
}

/** The relative change, e.g. "+12%". There is none when the previous period has no data. */
export function percentChange(currentValue: number | null, previousValue: number | null): PeriodComparison {
    if (currentValue === null || previousValue === null || previousValue === 0) {
        return { change: null, direction: 'flat' }
    }

    const percent = Math.round(((currentValue - previousValue) / previousValue) * 100)

    return { change: `${percent > 0 ? '+' : ''}${percent}%`, direction: direction(percent) }
}

/** The difference between two percentages, e.g. "-1.5 pts". */
export function pointChange(currentValue: number | null, previousValue: number | null): PeriodComparison {
    if (currentValue === null || previousValue === null) {
        return { change: null, direction: 'flat' }
    }

    const points = Math.round((currentValue - previousValue) * 10) / 10

    return { change: `${points > 0 ? '+' : ''}${points} pts`, direction: direction(points) }
}
