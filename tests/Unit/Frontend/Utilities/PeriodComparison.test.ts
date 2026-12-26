import assert from 'node:assert/strict'
import test from 'node:test'
import { percentChange, pointChange } from '../../../../resources/js/admin/Utilities/PeriodComparison.ts'

const none = { change: null, direction: 'flat' }

test('compares with the previous period', () => {
    assert.deepEqual(percentChange(112, 100), { change: '+12%', direction: 'up' })
    assert.deepEqual(percentChange(0, 100), { change: '-100%', direction: 'down' })
    assert.deepEqual(pointChange(10.1, 9.9), { change: '+0.2 pts', direction: 'up' })
    assert.deepEqual(pointChange(8.5, 10), { change: '-1.5 pts', direction: 'down' })
})

test('has no comparison when a period has no data', () => {
    assert.deepEqual(percentChange(5, null), none)
    assert.deepEqual(percentChange(null, 5), none)
    assert.deepEqual(pointChange(5, null), none)
    assert.deepEqual(pointChange(null, 5), none)
})

test('has no relative change from zero, but does have a difference in points', () => {
    assert.deepEqual(percentChange(5, 0), none)
    assert.deepEqual(pointChange(5, 0), { change: '+5 pts', direction: 'up' })
})

test('is flat when the change rounds to zero', () => {
    assert.deepEqual(percentChange(1001, 1000), { change: '0%', direction: 'flat' })
    assert.deepEqual(percentChange(999, 1000), { change: '0%', direction: 'flat' })
    assert.deepEqual(pointChange(9.96, 10), { change: '0 pts', direction: 'flat' })
})
