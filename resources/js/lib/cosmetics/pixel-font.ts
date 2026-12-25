/**
 * Letters made of pixels, in the size of the letters of Minecraft. We drew them, because the font of the game belongs to
 * Mojang. A space separates the letters of a row. The last row is below the line.
 */
const drawings: Record<string, string[]> = {
    'ABCDEFGHIJKLM': [
        '.XXX. XXXX. .XXX. XXXX. XXXXX XXXXX .XXXX X...X XXX ....X X...X X.... X...X',
        'X...X X...X X...X X...X X.... X.... X.... X...X .X. ....X X..X. X.... XX.XX',
        'XXXXX XXXX. X.... X...X XXX.. XXX.. X..XX XXXXX .X. ....X XXX.. X.... X.X.X',
        'X...X X...X X.... X...X X.... X.... X...X X...X .X. ....X X..X. X.... X...X',
        'X...X X...X X.... X...X X.... X.... X...X X...X .X. ....X X...X X.... X...X',
        'X...X X...X X...X X...X X.... X.... X...X X...X .X. X...X X...X X.... X...X',
        'X...X XXXX. .XXX. XXXX. XXXXX X.... .XXX. X...X XXX .XXX. X...X XXXXX X...X',
        '..... ..... ..... ..... ..... ..... ..... ..... ... ..... ..... ..... .....',
    ],
    'NOPQRSTUVWXYZ': [
        'X...X .XXX. XXXX. .XXX. XXXX. .XXXX XXXXX X...X X...X X...X X...X X...X XXXXX',
        'XX..X X...X X...X X...X X...X X.... ..X.. X...X X...X X...X .X.X. .X.X. ....X',
        'X.X.X X...X XXXX. X...X XXXX. .XXX. ..X.. X...X X...X X...X ..X.. ..X.. ...X.',
        'X..XX X...X X.... X...X X...X ....X ..X.. X...X X...X X...X .X.X. ..X.. ..X..',
        'X...X X...X X.... X...X X...X ....X ..X.. X...X .X.X. X.X.X X...X ..X.. .X...',
        'X...X X...X X.... X..X. X...X X...X ..X.. X...X .X.X. XX.XX X...X ..X.. X....',
        'X...X .XXX. X.... .XX.X X...X .XXX. ..X.. .XXX. ..X.. X...X X...X ..X.. XXXXX',
        '..... ..... ..... ..... ..... ..... ..... ..... ..... ..... ..... ..... .....',
    ],
    'abcdefghijklm': [
        '..... X.... ..... ....X ..... ..XX ..... X.... X ....X X... X. .....',
        '..... X.... ..... ....X ..... .X.. ..... X.... . ..... X... X. .....',
        '.XXX. X.XX. .XXX. .XX.X .XXX. XXXX .XXXX X.XX. X ....X X..X X. XX.X.',
        '....X XX..X X...X X..XX X...X .X.. X...X XX..X X ....X X.X. X. X.X.X',
        '.XXXX X...X X.... X...X XXXXX .X.. X...X X...X X ....X XX.. X. X.X.X',
        'X...X X...X X...X X...X X.... .X.. .XXXX X...X X X...X X.X. X. X...X',
        '.XXXX XXXX. .XXX. .XXXX .XXXX .X.. ....X X...X X X...X X..X .X X...X',
        '..... ..... ..... ..... ..... .... XXXX. ..... . .XXX. .... .. .....',
    ],
    'nopqrstuvwxyz': [
        '..... ..... ..... ..... ..... ..... .X. ..... ..... ..... ..... ..... .....',
        '..... ..... ..... ..... ..... ..... XXX ..... ..... ..... ..... ..... .....',
        'XXXX. .XXX. X.XX. .XX.X X.XX. .XXXX .X. X...X X...X X...X X...X X...X XXXXX',
        'X...X X...X XX..X X..XX XX..X X.... .X. X...X X...X X...X .X.X. X...X ...X.',
        'X...X X...X X...X X...X X.... .XXX. .X. X...X X...X X.X.X ..X.. X...X ..X..',
        'X...X X...X XXXX. .XXXX X.... ....X .X. X...X .X.X. X.X.X .X.X. .XXXX .X...',
        'X...X .XXX. X.... ....X X.... XXXX. ..X .XXXX ..X.. .XXXX X...X ....X XXXXX',
        '..... ..... X.... ....X ..... ..... ... ..... ..... ..... ..... XXXX. .....',
    ],
    '0123456789': [
        '.XXX. ..X.. .XXX. .XXX. ...XX XXXXX ..XX. XXXXX .XXX. .XXX.',
        'X...X .XX.. X...X X...X ..X.X X.... .X... X...X X...X X...X',
        'X..XX ..X.. ....X ....X .X..X XXXX. X.... ....X X...X X...X',
        'X.X.X ..X.. ..XX. ..XX. X...X ....X XXXX. ...X. .XXX. .XXXX',
        'XX..X ..X.. .X... ....X XXXXX ....X X...X ..X.. X...X ....X',
        'X...X ..X.. X...X X...X ....X X...X X...X ..X.. X...X ...X.',
        '.XXX. XXXXX XXXXX .XXX. ....X .XXX. .XXX. ..X.. .XXX. .XX..',
        '..... ..... ..... ..... ..... ..... ..... ..... ..... .....',
    ],
    '!"#$%&\'()*+,-./': [
        'X X.X .X.X. ..X.. X...X ..X.. X ..X X.. ... ..... . ..... . ....X',
        'X X.X .X.X. .XXXX X..X. .X.X. X .X. .X. X.X ..X.. . ..... . ...X.',
        'X ... XXXXX X.... ...X. ..X.. . X.. ..X .X. ..X.. . ..... . ...X.',
        'X ... .X.X. .XXX. ..X.. .XX.X . X.. ..X X.X XXXXX . XXXXX . ..X..',
        'X ... XXXXX ....X .X... X.XX. . X.. ..X ... ..X.. . ..... . .X...',
        '. ... .X.X. XXXX. .X..X X..X. . .X. .X. ... ..X.. X ..... X .X...',
        'X ... .X.X. ..X.. X...X .XX.X . ..X X.. ... ..... X ..... X X....',
        '. ... ..... ..... ..... ..... . ... ... ... ..... X ..... . .....',
    ],
    ':;<=>?@[\\]^_`{|}~': [
        '. . ...X ..... X... .XXX. .XXXX. XXX X.... XXX ..X.. ..... X. ..X X X.. ......',
        'X X ..X. ..... .X.. X...X X....X X.. .X... ..X .X.X. ..... .X .X. X .X. ......',
        'X X .X.. XXXXX ..X. ....X X.XX.X X.. .X... ..X X...X ..... .. .X. X .X. .XX..X',
        '. . X... ..... ...X ...X. X.XX.X X.. ..X.. ..X ..... ..... .. X.. X ..X X..XX.',
        '. . .X.. ..... ..X. ..X.. X.XXXX X.. ...X. ..X ..... ..... .. .X. X .X. ......',
        'X X ..X. XXXXX .X.. ..... X..... X.. ...X. ..X ..... ..... .. .X. X .X. ......',
        'X X ...X ..... X... ..X.. .XXXXX XXX ....X XXX ..... ..... .. ..X X X.. ......',
        '. X .... ..... .... ..... ...... ... ..... ... ..... XXXXX .. ... . ... ......',
    ],
}

type Glyph = {
    /** The filled pixels, in pixels of the interface. */
    pixels: [x: number, y: number][]
    /** The width and height of a pixel. */
    pixelSize: number
    /** The space until the next letter. */
    advance: number
}

const GAP = 1
const SPACE_ADVANCE = 4
/** The game shows symbols with 16 rows in the same height as letters. */
const SYMBOL_ROWS = 16
const SYMBOL_THRESHOLD = 110

const glyphs = new Map<string, Glyph>([[' ', { pixels: [], pixelSize: 1, advance: SPACE_ADVANCE }]])

Object.entries(drawings).forEach(([letters, rows]) => {
    const columns = rows.map(row => row.split(' '))
    Array.from(letters).forEach((letter, index) => {
        const pixels = columns.flatMap((row, y) => Array.from(row[index]).flatMap((pixel, x): [number, number][] => pixel === 'X' ? [[x, y]] : []))
        glyphs.set(letter, { pixels, pixelSize: 1, advance: columns[0][index].length + GAP })
    })
})

/** Makes pixels from a font of the browser, for symbols and for languages that we have no drawings for. */
const createSymbol = (symbol: string): Glyph => {
    const size = SYMBOL_ROWS * 2
    const canvas = document.createElement('canvas')
    canvas.width = size
    canvas.height = SYMBOL_ROWS
    const context = canvas.getContext('2d', { willReadFrequently: true })!
    context.font = `${SYMBOL_ROWS - 1}px sans-serif`
    context.textBaseline = 'alphabetic'
    // The selector asks for a plain symbol and not for a colored emoji
    context.fillText(`${symbol}\uFE0E`, 4, SYMBOL_ROWS - 3)

    const { data } = context.getImageData(0, 0, size, SYMBOL_ROWS)
    const filled: [number, number][] = []
    for (let y = 0; y < SYMBOL_ROWS; y++) {
        for (let x = 0; x < size; x++) {
            if (data[(y * size + x) * 4 + 3] > SYMBOL_THRESHOLD) {
                filled.push([x, y])
            }
        }
    }
    if (filled.length === 0) {
        return { pixels: [], pixelSize: 1, advance: SPACE_ADVANCE }
    }

    const left = Math.min(...filled.map(([x]) => x))
    const right = Math.max(...filled.map(([x]) => x))

    return {
        pixels: filled.map(([x, y]) => [(x - left) / 2, y / 2]),
        pixelSize: 0.5,
        advance: Math.ceil((right - left + 1) / 2) + GAP,
    }
}

const glyphOf = (letter: string): Glyph => {
    let glyph = glyphs.get(letter)
    if (!glyph) {
        glyph = createSymbol(letter)
        glyphs.set(letter, glyph)
    }

    return glyph
}

/** One letter with its color. An emoji can have two UTF-16 units, but it's one letter. */
export type Letter = { text: string, color: string }

export const widthOf = (letters: Letter[]): number => letters.reduce((width, { text }) => width + glyphOf(text).advance, 0)

/** The game draws the shadow with a quarter of the brightness. */
const SHADOW = 0.75

/** Draws one line of text with the shadow of the game. The unit is a pixel of the interface. */
export const drawLetters = (context: CanvasRenderingContext2D, letters: Letter[], left: number, top: number): void => {
    let x = left
    letters.forEach(({ text, color }) => {
        const { pixels, pixelSize, advance } = glyphOf(text)
        const fill = (offset: number, style: string) => {
            context.fillStyle = style
            pixels.forEach(([column, row]) => context.fillRect(x + column + offset, top + row + offset, pixelSize, pixelSize))
        }
        fill(pixelSize, color)
        fill(pixelSize, `rgba(0, 0, 0, ${SHADOW})`)
        fill(0, color)
        x += advance
    })
}
