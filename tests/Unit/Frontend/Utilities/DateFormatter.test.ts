import assert from 'node:assert/strict'
import test from 'node:test'
import {
    distance,
    formatDate,
    formatDateTime,
    formatDuration,
    formatPlayTime,
    formatRelative,
    formatWeekdayTime,
} from '../../../../resources/js/admin/Utilities/DateFormatter.ts'

test('has no text for a date that is missing or not valid', () => {
    for (const format of [formatDateTime, formatDate, formatWeekdayTime, formatRelative, distance]) {
        for (const value of [null, undefined, '', 'not a date']) {
            assert.equal(format(value), null, `${format.name}(${JSON.stringify(value)})`)
        }
    }
})

test('tells past dates from future dates', (context) => {
    context.mock.timers.enable({ apis: ['Date'], now: Date.parse('2026-12-19T12:00:00Z') })

    assert.equal(formatRelative('2026-12-16T12:00:00Z'), '3 days ago')
    assert.equal(formatRelative('2026-12-22T12:00:00Z'), 'in 3 days')
})

test('measures until now only when no end is given', (context) => {
    context.mock.timers.enable({ apis: ['Date'], now: Date.parse('2026-12-19T12:00:00Z') })

    assert.equal(distance('2026-12-15T12:00:00Z'), '4 days')
    assert.equal(distance('2026-12-15T12:00:00Z', '2026-12-17T12:00:00Z'), '2 days')
    assert.equal(distance('2026-12-15T12:00:00Z', null), null)
})

test('splits a duration into units, without the empty ones', () => {
    assert.equal(formatDuration(0), '0 seconds')
    assert.equal(formatDuration(59.9), '59 seconds')
    assert.equal(formatDuration(60), '1 minute')
    assert.equal(formatDuration(86399), '23 hours, 59 minutes, 59 seconds')
    assert.equal(formatDuration(86400), '1 day')
    assert.equal(formatDuration(2 * 86400 + 5), '2 days, 5 seconds')
})

test('shows a play time in one unit', () => {
    assert.equal(formatPlayTime(59), '59 sec')
    assert.equal(formatPlayTime(60), '1 min')
    assert.equal(formatPlayTime(1.5 * 3600), '1.5 hours')
    assert.equal(formatPlayTime(12.4 * 3600), '12 hours')
})
