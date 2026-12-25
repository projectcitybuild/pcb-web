import { Group } from 'three'
import { grain, grained, hash, over, pixelArt } from '../pixels'
import type { PixelPainter } from '../pixels'
import { createBox, createBoxes } from './boxes'
import type { Box, BoxPaint } from './boxes'

export type Item = {
    model: Group
    /** Whether the game shows a picture and not a block. */
    isFlat: boolean
}

const isEdge = (x: number, y: number, size = 16): boolean => x === 0 || y === 0 || x === size - 1 || y === size - 1

const solid = (boxes: Box[]): Item => ({ model: createBoxes(boxes), isFlat: false })

/** A full block. Its middle is at the origin, as in the game. */
const block = (paint: BoxPaint, isTransparent = false): Item =>
    solid([{ size: [16, 16, 16], at: [0, -8, 0], paint, isTransparent }])

/** An item without a 3D model, which the game shows as a picture with the thickness of one pixel. */
const flat = (rows: string[], palette: Record<string, string>): Item => {
    const group = new Group()
    const paint = pixelArt(rows, palette)
    rows.forEach((row, y) => Array.from(row).forEach((_, x) => {
        const color = paint(x, y)
        if (color !== null) {
            group.add(createBox({ size: [1, 1, 1], at: [x - 7.5, 7 - y, 0], paint: { side: () => color } }))
        }
    }))

    return { model: group, isFlat: true }
}

const OAK = '#B38E52'
const OAK_DARK = '#7B6135'

/** Rows of wood with a dark line between them. */
const planks: PixelPainter = (x, y) => y % 4 === 3 || x === (Math.floor(y / 4) % 2 === 0 ? 4 : 11) ? grain(OAK_DARK, x, y) : grain(OAK, x, y, 0.08)

const pumpkin: PixelPainter = (x, y) => {
    if (y > 13) {
        return grain('#8C4309', x, y)
    }

    return [0, 4, 8, 11, 15].includes(x) ? grain('#A8560A', x, y) : grain(y < 3 && hash(x, y) > 0.6 ? '#E5A348' : '#E28A1B', x, y, 0.06)
}
const pumpkinTop: PixelPainter = (x, y) => x > 5 && x < 9 && y > 4 && y < 9 ? grain('#A9850A', x, y, 0.25) : grain('#C8740F', x, y, 0.18)
const pumpkinFace = pixelArt([
    '................', '................', '....OY....YO....', '....YYY..YYY....', '....YWY..YWYY...', '....YWW...WWY...', '....WWW...WWW...', '................',
    '................', '...Y.OO.OO.Y....', '..YWYYYYYYYYYY..', '..OWWWWWWWWWWY..', '...OYY.OYO.YO...', '................', '................', '................',
], { O: '#FFC268', Y: '#FFE45A', W: '#FFFFA8' })

const melon: PixelPainter = (x, y) => {
    const stripe = (x + (hash(Math.floor(x / 4), y) > 0.6 ? 1 : 0)) % 4

    return grain(stripe === 0 ? '#4B6B16' : stripe === 2 ? '#8FA32B' : '#6F8F1F', x, y, 0.1)
}
const melonTop: PixelPainter = (x, y) => grain(hash(x, y) > 0.7 ? '#8FA32B' : hash(y, x) > 0.7 ? '#4B6B16' : '#6F8F1F', x, y, 0.08)

const nest: PixelPainter = (x, y) => {
    if (y === 3 || y === 7 || y === 11 || y === 15) {
        return grain('#80522F', x, y)
    }

    return y < 7 ? grain('#FBD04F', x, y, 0.08) : grain(y < 11 ? '#DDA24E' : '#C58A4A', x, y, 0.1)
}
const nestTop: PixelPainter = (x, y) => {
    const ring = Math.min(x, y, 15 - x, 15 - y)

    return ring === 0 || ring === 3 || ring === 6 ? grain('#8A5A2E', x, y) : grain('#FAD767', x, y, 0.05)
}
const nestDoors = pixelArt([
    '', '', '', '..........BBBB..', '..........BDDB..', '..........BDDB..', '..........BBBB..', '',
    '', '', '', '', '.BBBBB..........', '.BDDDB..........', '.BDDDB..........', '..BBB...........',
], { B: '#8B6147', D: '#553421' })

const leaves: PixelPainter = (x, y) => grain(hash(x, y) > 0.5 ? '#6B8C2B' : '#55702C', x, y, 0.12)
const flowers = pixelArt([
    '..PMP...P..PMP..', '..MGM...M..MGM..', '..PMP......PMP..', '................', '................', '...P...PMP...P..', '...M...MGM...M..', '.......PMP......',
], { P: '#C06AD8', M: '#D57BEA', G: '#5B5A1E' })
const azaleaSide: PixelPainter = (x, y) => y > 6 && hash(x, 7) < (y - 6) * 0.25 ? null : over(leaves, flowers)(x, y)
const azaleaTop = over(leaves, (x, y) => flowers((x + 5) % 16, y % 9))
const azaleaPlant: PixelPainter = (x, y) => y < 11 ? (hash(x, y) > 0.2 ? leaves(x, y) : null) : Math.abs(x - 7.5) < 1.5 || (y === 12 && x > 4 && x < 11) ? grain('#6B4E1C', x, y) : null

const glass: PixelPainter = (x, y) => {
    if (isEdge(x, y)) {
        return x === 15 || y === 15 ? '#A3D0DA' : '#D3EFEE'
    }

    return (x + y === 6 && x > 1 && x < 5) || (x + y === 25 && x > 11 && x < 14) ? '#D8F2F0' : null
}
const seaLantern: PixelPainter = (x, y) => {
    const ring = Math.min(x, y, 15 - x, 15 - y)
    if (ring === 0) {
        return grain('#558E7F', x, y)
    }

    return ring === 1 ? grain('#A9CFC4', x, y) : grain('#E0E9E1', x, y, 0.03)
}

const tableFrame: PixelPainter = (x, y) => {
    if (x === 0 || x === 15) {
        return '#1C160E'
    }
    if (x === 7 || x === 8 || (y === 0 && x > 5 && x < 10)) {
        return grain('#42231A', x, y)
    }

    return y % 4 === 3 ? grain(OAK_DARK, x, y) : grain(OAK, x, y, 0.08)
}
const tableTools = pixelArt([
    '', '', '', '...........KKK..', '...........K.K..', '..K........KKK..', '..K........GWW..', '..K........GWW..', '..K.........WW..', '.GGW........WW..', '.GGW.........W..', '..............',
], { K: '#2B1B0E', G: '#B9B9B9', W: '#DDDDDD' })
const tablePliers = pixelArt([
    '', '', '', '', '', '...K.K..........', '...K.K..........', '....W...........', '...WGW..........', '...G.G..........',
], { K: '#3A2412', G: '#B9B9B9', W: '#DDDDDD' })
const tableTop: PixelPainter = (x, y) => {
    const ring = Math.min(x, y, 15 - x, 15 - y)
    if (ring === 0) {
        return grain('#5E2F1C', x, y)
    }
    if ((x < 3 || x > 12) && (y < 3 || y > 12)) {
        return grain(OAK, x, y)
    }
    if (ring === 3 || (ring > 3 && [6, 9].some(line => x === line || y === line))) {
        return grain('#4E3122', x, y)
    }

    return grain('#AD693B', x, y, 0.06)
}

const chestWood = (width: number, height: number): PixelPainter => (x, y) =>
    x === 0 || y === 0 || x === width - 1 || y === height - 1 ? grain('#3A3021', x, y) : grain('#A06B22', x, y, 0.1)
const barrelSide: PixelPainter = (x, y) => {
    if (y === 3 || y === 4 || y === 11 || y === 12) {
        return grain('#33312F', x, y)
    }

    return [1, 5, 9, 13].includes(x) ? grain('#5C4326', x, y) : grain('#8C673A', x, y, 0.08)
}
const barrelTop: PixelPainter = (x, y) => {
    const ring = Math.min(x, y, 15 - x, 15 - y)
    if (x > 2 && x < 5 && y > 7 && y < 10) {
        return grain('#7C7C7C', x, y)
    }

    return ring === 1 ? grain('#5C4326', x, y) : grain('#8C673A', x, y, 0.1)
}

const lecternBase = over(planks, (x, y) => y > 11 && x > 4 && x < 11 ? grain('#932323', x, y) : null)
const lecternFront = pixelArt(['DDDDDDDD', 'DDDDDDDD', 'D......D', 'RYRRGGBB', 'RORRGGBB', 'RRRRGGBB', 'DDDDDDDD', '........'], {
    D: '#3E2E16', R: '#8C1F14', Y: '#D3C12F', O: '#B5702F', G: '#6E8A17', B: '#35639F',
})
const lecternTop: PixelPainter = (x, y) => {
    const ring = Math.min(x, y, 15 - x, 12 - y)

    return ring === 1 || ring === 3 ? grain('#98784A', x, y) : grain('#BC9A60', x, y, 0.05)
}

/** The desk is low at the front. */
const lectern = (): Item => {
    const model = createBoxes([
        { size: [16, 2, 16], at: [0, -8, 0], paint: { side: planks, top: lecternBase } },
        { size: [8, 13, 8], at: [0, -6, 0], paint: { side: grained('#A8854E'), front: over(grained('#A8854E'), lecternFront) } },
    ])
    const desk = createBoxes([{ size: [15.975, 4, 13], at: [0, 4, -1.5], paint: { side: planks, top: lecternTop } }])
    desk.rotation.x = Math.PI / 8
    model.add(desk)

    return { model, isFlat: false }
}

const floweringAzalea = (): Item => {
    const { model } = solid([{ size: [16, 11, 16], at: [0, -3, 0], paint: { side: azaleaSide, top: azaleaTop, bottom: leaves }, isTransparent: true }])
    // Two pictures that cross each other
    const plant = createBoxes([
        { size: [22, 16, 0], at: [0, -8, 0], paint: { side: (x, y) => azaleaPlant(Math.floor(x * 16 / 22), y) }, isTransparent: true },
        { size: [0, 16, 22], at: [0, -8, 0], paint: { side: (x, y) => azaleaPlant(Math.floor(x * 16 / 22), y) }, isTransparent: true },
    ])
    plant.rotation.y = Math.PI / 4
    model.add(plant)

    return { model, isFlat: false }
}

const items: Record<string, () => Item> = {
    jack_o_lantern: () => block({ side: pumpkin, top: pumpkinTop, front: over(pumpkin, pumpkinFace) }),
    melon: () => block({ side: melon, top: melonTop }),
    bee_nest: () => block({ side: nest, top: nestTop, front: over(nest, nestDoors) }),
    flowering_azalea: floweringAzalea,
    glass: () => block({ side: glass }, true),
    sea_lantern: () => block({ side: seaLantern }),
    cake: () => flat([
        '................', '....TTTTTTTT....', '..TTCCCCCCCCTT..', '.TCWWRWWRRWWWCT.', '.TWRWWWRHHRWRWT.', 'TCWWWWWWRRWWWRCT', 'TCWWRWWWTTWWWWCT', 'TCCWWWWWWWRWWCCT',
        'BTCCCCCCCCCCCTTB', 'BOTCCCCCCCCCTTBK', 'BOOTTCCCCTTTOBBK', 'BOLOOTLOCTLOTOBK', '.BLLLOLLOLLLOBK.', '..KBOLLLLOOBKK..', '....KKKKKKKK....', '................',
    ], { T: '#D9C9AC', C: '#FBF3DD', W: '#FFFFFF', R: '#D2202B', H: '#F0685A', B: '#6B2E16', O: '#A44A1C', L: '#C75F22', K: '#3A1A0C' }),
    crafting_table: () => block({ side: over(tableFrame, tablePliers), top: tableTop, bottom: planks, front: over(tableFrame, tableTools) }),
    lectern,
    chest: () => solid([
        { size: [14, 10, 14], at: [0, -8, 0], paint: { side: chestWood(14, 10) } },
        { size: [14, 5, 14], at: [0, 1, 0], paint: { side: chestWood(14, 5), top: chestWood(14, 14) } },
        { size: [2, 4, 1], at: [0, -1, 7.5], paint: '#A5A5A5' },
    ]),
    barrel: () => block({ side: barrelSide, top: barrelTop }),
    diamond_pickaxe: () => flat([
        '................', '................', '......KKKKK.....', '.....KHCCCCKBb..', '......KKKDCCbD..', '.........bBCCK..', '........bBDKCCK.', '.......bBD.KCDK.',
        '......bBD..KCDK.', '.....bBD...KCDK.', '....bBD....KHDK.', '...bBD......K...', '..bBD...........', '..BbD...........', '..DD............', '................',
    ], { K: '#0F3B36', H: '#3DEFD2', C: '#2CC3AC', D: '#2A1E0B', B: '#8A6727', b: '#4C3817' }),
    fishing_rod: () => flat([
        '................', '.............gG.', '............gBD.', '...........gBDg.', '..........gBD.g.', '.........gBD..g.', '........gBD...G.', '.......gBD....G.',
        '......gBD.....G.', '.....gBD......G.', '....gBD.......g.', '...bBMMD.....g..', '..bBDMmD..W.W...', '..BbD.D...mW....', '..DD............', '................',
    ], { B: '#8A6727', b: '#4C3817', D: '#2A1E0B', g: '#44444A', G: '#6C6C70', M: '#AFAFAF', m: '#8D8D8D', W: '#FFFFFF' }),
    sunflower: () => flat([
        '................', '................', '................', '................', '......OYYO......', '.....YLYYLY.....', '....OYOBOOYO....', '....YLOCBOYL....',
        '....YYOBCOYY....', '....OYOOBOYO....', '.....LYYYLY.....', '......OYLO......', '................', '................', '................', '................',
    ], { Y: '#FFD52F', L: '#FFEA4F', O: '#F0A326', B: '#C97A2C', C: '#A85A1C' }),
    lantern: () => flat([
        '................', '........K.......', '.......KG.......', '.......KG.......', '........K.......', '......KGGK......', '......RRRR......', '.....KGGGGK.....',
        '.....RAOOAR.....', '.....RAYYAR.....', '.....RYWLYR.....', '.....RYLWYR.....', '.....RAYYAR.....', '.....KGGGGK.....', '................', '................',
    ], { K: '#3A4150', G: '#4C5464', R: '#8A4B30', O: '#D9702C', A: '#EFA04D', Y: '#FFD873', L: '#FFF27E', W: '#FFFFD2' }),
}

/** The items that have a drawing. */
export const itemNames = Object.keys(items)

/**
 * Makes the model of a Minecraft item, or returns null if nobody drew it yet.
 */
export const createItem = (name: string): Item | null => items[name]?.() ?? null
