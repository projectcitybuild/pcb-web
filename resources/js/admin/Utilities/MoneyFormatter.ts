const formatter = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', trailingZeroDisplay: 'stripIfInteger' })

/** An amount in cents, e.g. "$1,250" or "$12.50". */
export function formatCents(cents: number): string {
    return formatter.format(cents / 100)
}
