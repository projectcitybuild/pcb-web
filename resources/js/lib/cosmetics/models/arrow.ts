import type { Group } from 'three'
import { grain, grained } from '../pixels'
import type { PixelPainter } from '../pixels'
import { createBoxes } from './boxes'

/** An arrow that flies to +z. Its middle is at the origin. */
export const createArrow = (): Group => {
    const arrow = createBoxes([
        { size: [1, 1, 13], at: [0, -0.5, -0.5], paint: '#896727' },
        { size: [2, 2, 2], at: [0, -1, 6], paint: '#8E8E8E' },
        { size: [1, 1, 1], at: [0, -0.5, 7.5], paint: '#C6C6C6' },
        { size: [0, 5, 4], at: [0, -2.5, -6], paint: '#E8E8E8' },
        { size: [5, 0, 4], at: [0, 0, -6], paint: '#E8E8E8' },
    ])
    // The game turns the feathers into the shape of an X
    arrow.rotation.z = Math.PI / 4

    return arrow
}

const bullseye: PixelPainter = (x, y) => {
    const ring = Math.floor(Math.max(Math.abs(x - 7.5), Math.abs(y - 7.5)) / 2)

    return grain(ring % 2 === 0 ? '#D8473F' : '#F0E4DA', x, y, 0.06)
}

/** A target on top of another block. Its front is at z = 0, and the bullseye is 1.5 blocks high. */
export const createTarget = (): Group => createBoxes([
    { size: [16, 16, 16], at: [0, 16, 8], paint: { side: bullseye, top: bullseye } },
    { size: [16, 16, 16], at: [0, 0, 8], paint: { side: grained('#C9A227', 0.2) } },
])
