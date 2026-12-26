import assert from 'node:assert/strict'
import test from 'node:test'
import { formatLocationCoordinates } from '../../../../resources/js/admin/Utilities/LocationCoordinates.ts'

test('shows coordinates of zero', () => {
    assert.equal(formatLocationCoordinates([0, '64.5', -12]), '0, 64.5, -12')
})

test('has no location to copy when a coordinate is missing', () => {
    for (const missing of [null, undefined, '', ' ', 'NaN']) {
        assert.equal(formatLocationCoordinates([1, missing, 3]), null, `coordinate: ${JSON.stringify(missing)}`)
    }
})
