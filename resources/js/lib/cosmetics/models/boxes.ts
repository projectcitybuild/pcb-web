import { BoxGeometry, DoubleSide, FrontSide, Group, Mesh, MeshLambertMaterial } from 'three'
import type { Texture } from 'three'
import { createPixelTexture, grained } from '../pixels'
import type { PixelPainter } from '../pixels'

/**
 * The painters of each side. A side without a painter uses `side`. The column 0 of `side` is at the front, and the last
 * row of `top` is at the front.
 */
export type BoxPaint = {
    side: PixelPainter
    top?: PixelPainter
    bottom?: PixelPainter
    front?: PixelPainter
    back?: PixelPainter
}

/** Sizes and positions are in pixels: 16 are one block. The position is the middle of the bottom of the box. */
export type Box = {
    size: [width: number, height: number, depth: number]
    at: [x: number, y: number, z: number]
    paint: BoxPaint | string
    isTransparent?: boolean
}

const PIXEL = 1 / 16
/** Some parts of the game have no thickness, for example wings. */
const MIN_THICKNESS = 0.02

export const createBox = ({ size, at, paint, isTransparent = false }: Box): Mesh => {
    const [width, height, depth] = size
    const painters: BoxPaint = typeof paint === 'string' ? { side: grained(paint) } : paint
    const material = (painter: PixelPainter, columns: number, rows: number): MeshLambertMaterial => {
        const map: Texture = createPixelTexture(Math.max(1, Math.round(columns)), Math.max(1, Math.round(rows)), painter)

        return new MeshLambertMaterial({
            map,
            transparent: isTransparent,
            alphaTest: isTransparent ? 0.01 : 0,
            side: isTransparent && Math.min(width, height, depth) > 0 ? DoubleSide : FrontSide,
        })
    }

    const blocks = (pixels: number) => Math.max(pixels, MIN_THICKNESS) * PIXEL
    const mesh = new Mesh(new BoxGeometry(blocks(width), blocks(height), blocks(depth)), [
        material(painters.side, depth, height),
        material((x, y) => painters.side(Math.round(depth) - 1 - x, y), depth, height),
        material(painters.top ?? painters.side, width, depth),
        material(painters.bottom ?? painters.top ?? painters.side, width, depth),
        material(painters.front ?? painters.side, width, height),
        material(painters.back ?? painters.side, width, height),
    ])
    mesh.position.set(at[0] * PIXEL, (at[1] + height / 2) * PIXEL, at[2] * PIXEL)

    return mesh
}

export const createBoxes = (boxes: Box[]): Group => {
    const group = new Group()
    group.add(...boxes.map(createBox))

    return group
}
