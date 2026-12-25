import { CanvasTexture, NearestFilter, SRGBColorSpace } from 'three'

/** Returns a CSS color, or null for a transparent pixel. y = 0 is the top row. */
export type PixelPainter = (x: number, y: number) => string | null

export const createPixelTexture = (width: number, height: number, paint: PixelPainter): CanvasTexture => {
    const canvas = document.createElement('canvas')
    canvas.width = width
    canvas.height = height
    const context = canvas.getContext('2d')!

    for (let y = 0; y < height; y++) {
        for (let x = 0; x < width; x++) {
            const color = paint(x, y)
            if (color !== null) {
                context.fillStyle = color
                context.fillRect(x, y, 1, 1)
            }
        }
    }

    return toPixelTexture(canvas)
}

/** Keeps the pixels sharp. */
export const toPixelTexture = (canvas: HTMLCanvasElement): CanvasTexture => {
    const texture = new CanvasTexture(canvas)
    texture.magFilter = NearestFilter
    texture.minFilter = NearestFilter
    texture.colorSpace = SRGBColorSpace

    return texture
}

/** Makes a painter from rows of characters. A character without a color is transparent. */
export const pixelArt = (rows: string[], palette: Record<string, string>): PixelPainter =>
    (x, y) => palette[rows[y]?.[x] ?? ''] ?? null

/** Puts a drawing on top of a surface. */
export const over = (base: PixelPainter, drawing: PixelPainter): PixelPainter => (x, y) => drawing(x, y) ?? base(x, y)

export const hash = (x: number, y: number): number => {
    const value = Math.sin(x * 127.1 + y * 311.7) * 43758.5453

    return value - Math.floor(value)
}

/** Makes a color a bit lighter or darker from pixel to pixel, so a surface doesn't look flat. */
export const grain = (color: string, x: number, y: number, strength = 0.12): string => {
    const factor = 1 + (hash(x, y) - 0.5) * 2 * strength
    const channels = [1, 3, 5].map(start => Math.min(255, Math.round(parseInt(color.slice(start, start + 2), 16) * factor)))

    return `rgb(${channels.join(', ')})`
}

export const grained = (color: string, strength?: number): PixelPainter => (x, y) => grain(color, x, y, strength)
