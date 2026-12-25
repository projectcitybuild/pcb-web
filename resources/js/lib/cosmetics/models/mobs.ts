import { Group } from 'three'
import { grain, grained, over, pixelArt } from '../pixels'
import type { PixelPainter } from '../pixels'
import { createBox } from './boxes'
import type { BoxPaint } from './boxes'

export type Mob = {
    model: Group
    flies: boolean
    animate: (elapsedSeconds: number) => void
}

type Vector = [x: number, y: number, z: number]

/**
 * A part of a mob, with the numbers of the Minecraft 26.2 models: 16 pixels are one block, y goes down, and -z is the
 * front. PCBridge makes pets babies, so these are the models of babies if the game has them.
 */
type Part = {
    at?: Vector
    /** Radians. */
    turn?: Vector
    boxes?: { from: Vector, size: Vector, paint: BoxPaint | string, isTransparent?: boolean }[]
    parts?: Record<string, Part>
}

/** The height of the floor in the models of the game. */
const FLOOR = 24
const TICKS_PER_SECOND = 20

const createPart = ({ at = [0, 0, 0], turn = [0, 0, 0], boxes = [], parts = {} }: Part, joints: Record<string, Group>): Group => {
    const group = new Group()
    group.position.set(at[0] / 16, -at[1] / 16, -at[2] / 16)
    group.rotation.set(turn[0], -turn[1], -turn[2], 'ZYX')
    boxes.forEach(({ from: [x, y, z], size, paint, isTransparent }) => {
        const [width, height, depth] = size
        group.add(createBox({ size, at: [x + width / 2, -y - height, -z - depth / 2], paint, isTransparent }))
    })
    Object.entries(parts).forEach(([name, part]) => {
        joints[name] = createPart(part, joints)
        group.add(joints[name])
    })

    return group
}

const createModel = (parts: Record<string, Part>): { model: Group, joints: Record<string, Group> } => {
    const joints: Record<string, Group> = {}
    const model = new Group()
    const body = createPart({ parts }, joints)
    body.position.y = FLOOR / 16
    model.add(body)

    return { model, joints }
}

/** Pets on the ground have no AI, so they stand still. */
const standing = (parts: Record<string, Part>): Mob => ({ model: createModel(parts).model, flies: false, animate: () => {} })

const legs = (
    { x, y, front, back }: { x: number, y: number, front: number, back: number },
    box: { from: Vector, size: Vector, paint: BoxPaint | string },
): Record<string, Part> => Object.fromEntries([[-x, front], [x, front], [-x, back], [x, back]].map(([side, z], index) =>
    [`leg${index}`, { at: [side, y, z], boxes: [box] } satisfies Part]))

/** The last rows have a different color, for example for paws. */
const socks = (color: string, sock: string, height: number, sockHeight = 1): BoxPaint => ({
    side: (x, y) => grain(y >= height - sockHeight ? sock : color, x, y, 0.06),
    bottom: grained(sock, 0.06),
})

const cat = (): Mob => {
    const coat = '#EBA035'
    const stripes: PixelPainter = (x, y) => grain(x % 3 === 1 ? '#DE8829' : coat, x, y, 0.04)
    const acrossStripes: PixelPainter = (x, y) => grain(y % 3 === 1 ? '#DE8829' : coat, x, y, 0.04)

    return standing({
        head: { at: [0, 20, -3.125], boxes: [
            { from: [-2.5, -3, -2.875], size: [5, 4, 4], paint: { side: stripes, top: acrossStripes, front: over(grained(coat, 0.04), pixelArt(['.D.D.', 'G...G', '.....', '.....'], { D: '#DE8829', G: '#4C8C16' })) } },
            { from: [-2, -4, -0.875], size: [1, 1, 2], paint: '#DE8829' },
            { from: [1, -4, -0.875], size: [1, 1, 2], paint: '#DE8829' },
            { from: [-1.5, -1, -3.875], size: [3, 2, 1], paint: { side: grained('#EFCFA4', 0.04), front: pixelArt(['WPW', 'WWW'], { P: '#C9756F', W: '#EFD9B8' }) } },
        ] },
        body: { at: [0, 20.5, 0.5], boxes: [{ from: [-2, -1.5, -3.5], size: [4, 3, 7], paint: { side: over(stripes, (_, y) => y === 2 ? '#E9E4DA' : null), top: acrossStripes, bottom: grained('#E9E4DA', 0.03), front: grained(coat, 0.04) } }] },
        ...legs({ x: 1, y: 22, front: -1.5, back: 2.5 }, { from: [-0.5, 0, -1], size: [1, 2, 2], paint: socks(coat, '#EFEAE2', 2) }),
        tail: { at: [0, 19.107, 3.9151], turn: [-0.567232, 0, 0], boxes: [{ from: [-0.5, -0.107, 0.0849], size: [1, 1, 5], paint: { side: stripes, top: acrossStripes, front: grained('#F4F1EC', 0.03), back: grained('#F4F1EC', 0.03) } }] },
    })
}

const wolf = (): Mob => {
    const coat = grained('#D3CFCD', 0.07)
    const ear: BoxPaint = { side: coat, front: pixelArt(['DW', 'BD'], { D: '#A9A29D', W: '#D3CFCD', B: '#B59277' }) }

    return standing({
        head: { at: [0, 18.25, -4], boxes: [
            { from: [-2.99, -3.25, -3], size: [6, 5, 5], paint: { side: coat, front: over(coat, pixelArt(['......', '......', 'KB..BK', 'B.BB.B', 'B....B'], { K: '#1C1C1C', B: '#A78463' })) } },
            { from: [-1.5, -0.24, -5], size: [3, 2, 2], paint: { side: grained('#D5B8A0', 0.05), front: pixelArt(['CKC', 'WWW'], { C: '#D5B8A0', K: '#1C1C1C', W: '#EDE4DD' }) } },
        ], parts: {
            rightEar: { at: [-2, -4.25, -0.5], boxes: [{ from: [-1, -1, -0.5], size: [2, 2, 1], paint: ear }] },
            leftEar: { at: [2, -4.25, -0.5], boxes: [{ from: [-1, -1, -0.5], size: [2, 2, 1], paint: ear }] },
        } },
        body: { at: [0, 19, 0], boxes: [{ from: [-3, -2, -4], size: [6, 4, 8], paint: { side: coat, bottom: grained('#B5B0AC', 0.06) } }] },
        ...legs({ x: 1.5, y: 21, front: -3, back: 3 }, { from: [-1, 0, -1], size: [2, 3, 2], paint: { side: coat } }),
        tail: { at: [0, 19, 3], turn: [-0.5236, 0, 0], parts: {
            tailTip: { at: [0, -0.6, 0.2], turn: [-3.1, 0, 0], boxes: [{ from: [-1, -5.7, -1], size: [2, 6, 2], paint: { side: coat } }] },
        } },
    })
}

const fox = ({ coat, shade, belly, ears, paws, tailTip, eyes }: Record<'coat' | 'shade' | 'belly' | 'ears' | 'paws' | 'tailTip' | 'eyes', string>): Mob => {
    const fur = grained(coat, 0.05)
    const shadedBelow = (row: number): PixelPainter => (x, y) => grain(y >= row ? shade : coat, x, y, 0.05)
    const ear: BoxPaint = { side: fur, front: pixelArt(['CK', 'KK'], { C: coat, K: ears }), back: grained(ears, 0.05) }

    return standing({
        head: { at: [0, 18.125, 0.125], boxes: [
            { from: [-3, -2.125, -5.125], size: [6, 5, 5], paint: { side: shadedBelow(3), top: fur, bottom: grained(belly), front: over(fur, pixelArt(['......', '......', '.K..K.', '......', 'WW..WW'], { K: eyes, W: '#F7F3EF' })) } },
            { from: [-1, 0.875, -7.125], size: [2, 2, 2], paint: { side: shadedBelow(1), top: over(fur, (_, y) => y === 1 ? eyes : null), front: pixelArt(['KK', 'WW'], { K: eyes, W: '#F7F3EF' }) } },
            { from: [-3, -4.125, -4.125], size: [2, 2, 1], paint: ear },
            { from: [1, -4.125, -4.125], size: [2, 2, 1], paint: ear },
        ] },
        body: { at: [0, 20, 2], boxes: [{ from: [-2.5, -2, -3], size: [5, 4, 6], paint: { side: shadedBelow(3), top: fur, bottom: grained(belly, 0.05), front: grained(belly, 0.05) } }], parts: {
            tail: { at: [0, -0.5, 3], boxes: [{ from: [-1.5, -1.48, -1], size: [3, 3, 6], paint: { side: (x, y) => grain(x > 3 ? tailTip : coat, x, y, 0.05), top: (x, y) => grain(y < 2 ? tailTip : coat, x, y, 0.05), back: grained(tailTip, 0.03) } }] },
        } },
        ...legs({ x: 1.5, y: 22, front: 0, back: 4 }, { from: [-1, 0, -1], size: [2, 2, 2], paint: socks(paws, paws, 2) }),
    })
}

const rabbit = (): Mob => {
    const fur = grained('#96694A', 0.06)
    const light = '#BC9777'
    const ear: BoxPaint = { side: fur, front: over(fur, pixelArt(['..', 'L.', 'L.', 'L.'], { L: light })) }
    const frontLeg = (side: number): Part => ({ at: [side, 1, -0.5], turn: [0.3927, 0, 0], parts: {
        [`paw${side}`]: { at: [0, 1, 0], turn: [-0.3927, 0, 0], boxes: [{ from: [-0.5, -1.5, -0.5], size: [1, 3, 1], paint: { side: fur } }] },
    } })

    return standing({
        body: { at: [0, 23, 1.6], parts: {
            back: { at: [0, -2, -1.6], turn: [-0.5236, 0, 0], boxes: [{ from: [-2, -2, -3], size: [4, 3, 6], paint: { side: over(fur, (_, y) => y === 2 ? light : null), top: fur, bottom: grained(light) } }] },
            tail: { at: [-0.1, -2.2, 2], turn: [-0.5236, 0, 0], boxes: [{ from: [-1.4, -2.0268, -1.0177], size: [3, 3, 3], paint: { side: grained(light, 0.05) } }] },
            head: { at: [0, -5, -2.6], boxes: [{ from: [-2.5, -3, -3], size: [5, 4, 4], paint: { side: fur, front: over(fur, pixelArt(['.....', 'K...K', 'K.P.K', '..L..'], { K: '#2E2018', P: '#EFA9B4', L: light })) } }], parts: {
                rightEar: { at: [-1.5, -3.5, -0.5], boxes: [{ from: [-1, -3.5, -0.5], size: [2, 4, 1], paint: ear }] },
                leftEar: { at: [1.5, -3.5, -0.5], boxes: [{ from: [-1, -3.5, -0.5], size: [2, 4, 1], paint: ear }] },
            } },
            frontLegs: { at: [0, -2.5, -2.6], parts: { left: frontLeg(1), right: frontLeg(-1) } },
        } },
        backLegs: { at: [0, 23, 2], parts: {
            leftLeg: { at: [1.5, 0.5, 0.5], turn: [0, Math.PI, 0], parts: { leftHaunch: { at: [1, 0, 0.5], turn: [0, -0.7854, 0], boxes: [{ from: [-2, -0.5, 0], size: [2, 1, 3], paint: '#7F573B' }] } } },
            rightLeg: { at: [-1.5, 0.5, 0.5], turn: [0, Math.PI, 0], parts: { rightHaunch: { at: [0.5, 0, -0.9], turn: [0, 0.7854, 0], boxes: [{ from: [-2, -0.5, 0], size: [2, 1, 3], paint: '#7F573B' }] } } },
        } },
    })
}

const panda = (): Mob => {
    const [black, white] = ['#1B1B21', '#E9E9E6']
    const fur = grained(white, 0.04)
    const ear: BoxPaint = { side: grained(black, 0.1) }

    return standing({
        body: { at: [0, 18.5, 2.5], boxes: [{ from: [-4.5, -3.5, -5.5], size: [9, 7, 11], paint: {
            side: (x, y) => grain((x > 0 && x < 5) || y > 5 ? black : white, x, y, 0.05),
            top: (x, y) => grain(y > 5 && y < 10 ? black : white, x, y, 0.05),
            bottom: grained('#8B8B8B', 0.05),
            front: (x, y) => grain(x === 0 || x === 8 || y > 4 ? black : white, x, y, 0.05),
            back: (x, y) => grain(y > 5 ? black : white, x, y, 0.05),
        } }] },
        head: { at: [0, 19, -3], boxes: [
            { from: [-3.5, -3, -5], size: [7, 6, 5], paint: { side: fur, front: over(fur, pixelArt(['.......', '.......', 'KKK.KKK', 'KWK.KWK', '.......', '.......'], { K: black, W: '#F8F8F8' })) } },
            { from: [-2, 1, -6], size: [4, 2, 1], paint: { side: fur, front: over(fur, pixelArt(['.KK.', '....'], { K: black })) } },
            { from: [-4.5, -4, -3.5], size: [3, 3, 1], paint: ear },
            { from: [1.5, -4, -3.5], size: [3, 3, 1], paint: ear },
        ] },
        ...legs({ x: 3, y: 22, front: -1.5, back: 6.5 }, { from: [-1.5, 0, -1.5], size: [3, 2, 3], paint: black }),
    })
}

const axolotl = (): Mob => {
    const skin = grained('#FBC6E2', 0.03)
    const [pink, dark] = ['#F07FB0', '#DC5590']
    const fin = (paint: PixelPainter): BoxPaint => ({ side: paint })
    const leg = (side: 1 | -1, z: number): Part => ({ at: [side * 2, 0.25, z], boxes: [{ from: [side === 1 ? 0 : -3, 0, -0.5], size: [3, 0, 1], paint: pink }] })
    const gill: PixelPainter = (x, y) => y % 2 === 0 ? (x < 2 ? pink : dark) : x === 0 ? pink : null

    return standing({
        body: { at: [0, 22.75, 1.75], boxes: [
            { from: [-2, -0.75, -2.75], size: [4, 2, 6], paint: { side: skin, bottom: grained('#E993C4', 0.04) } },
            { from: [0, -1.75, -2.75], size: [0, 3, 5], paint: fin(grained(pink, 0.05)), isTransparent: true },
        ], parts: {
            leg0: leg(1, -1.25), leg1: leg(-1, -1.25), leg2: leg(1, 1.75), leg3: leg(-1, 1.75),
            tail: { at: [0, -0.25, 3.25], boxes: [{ from: [0, -1.5, -1], size: [0, 3, 8], paint: fin((x, y) => x > 6 && y !== 1 ? null : grain(y === 1 ? '#FBC6E2' : pink, x, y, 0.04)), isTransparent: true }] },
            head: { at: [0, 0.25, -2.75], boxes: [
                { from: [-3, -2, -4], size: [6, 3, 4], paint: { side: skin, bottom: grained('#E993C4', 0.04), front: over(skin, pixelArt(['......', 'K.PP.K', '......'], { K: '#38104F', P: dark })) } },
            ], parts: {
                leftGills: { at: [3, -0.5, -2], boxes: [{ from: [0, -3.5, 0], size: [3, 5, 0], paint: { side: gill, back: (x, y) => gill(2 - x, y) }, isTransparent: true }] },
                rightGills: { at: [-3, -0.5, -2], boxes: [{ from: [-3, -3.5, 0], size: [3, 5, 0], paint: { side: (x, y) => gill(2 - x, y), back: gill }, isTransparent: true }] },
                topGills: { at: [0, -2, -2], boxes: [{ from: [-3, -3, 0], size: [6, 3, 0], paint: { side: (x, y) => y === 2 || x % 2 === 1 - Math.floor(x / 3) ? (y === 0 ? dark : pink) : null }, isTransparent: true }] },
            } },
        } },
    })
}

/** How far the wings of birds are open. They never land, because the server moves them without physics. */
const flapAngle = (elapsedSeconds: number): number => Math.sin(elapsedSeconds * TICKS_PER_SECOND * 2 * 0.9) + 1

const chicken = (): Mob => {
    const down: PixelPainter = (x, y) => grain(y === 0 ? '#FFDB30' : y === 3 ? '#EE9F0F' : '#FFC519', x, y, 0.03)
    const leg = (side: number): Part => ({ at: [side, 22, 0.5], boxes: [
        { from: [-0.5, 0, 0], size: [1, 2, 0], paint: '#8A5F2C' },
        { from: [-0.5, 2, -1], size: [1, 0, 1], paint: '#8A5F2C' },
    ] })
    const { model, joints } = createModel({
        body: { at: [0, 20.25, -1.25], boxes: [
            { from: [-2, -2.25, -0.75], size: [4, 4, 4], paint: { side: down, top: grained('#FFDB30', 0.03), bottom: grained('#EE9F0F', 0.03), front: over(down, pixelArt(['....', 'K..K', '....', '....'], { K: '#0E0E0E' })) } },
            { from: [-1, -0.25, -1.75], size: [2, 1, 1], paint: '#95672F' },
        ] },
        leftLeg: leg(1),
        rightLeg: leg(-1),
        rightWing: { at: [2, 20, 0], boxes: [{ from: [0, 0, -1], size: [1, 0, 2], paint: '#FFC519' }] },
        leftWing: { at: [-2, 20, 0], boxes: [{ from: [-1, 0, -1], size: [1, 0, 2], paint: '#FFC519' }] },
    })

    return {
        model,
        flies: false,
        animate: elapsed => {
            joints.rightWing.rotation.z = -flapAngle(elapsed)
            joints.leftWing.rotation.z = flapAngle(elapsed)
        },
    }
}

const parrot = (): Mob => {
    const red = grained('#EA0A0A', 0.05)
    const wing: BoxPaint = { side: (x, y) => grain(y < 2 ? '#EA0A0A' : y === 2 ? '#FFE000' : '#1B7CF2', x, y, 0.04) }
    const leg = (side: number): Part => ({ at: [side, 22, -1.05], turn: [-0.0299 + 0.6981317, 0, 0], boxes: [{ from: [-0.5, 0, -0.5], size: [1, 2, 1], paint: '#A5877A' }] })
    const { model, joints } = createModel({
        body: { at: [0, 16.5, -3], turn: [0.4937, 0, 0], boxes: [{ from: [-1.5, 0, -1.5], size: [3, 6, 3], paint: { side: red } }] },
        tail: { at: [0, 21.07, 1.16], turn: [1.015, 0, 0], boxes: [{ from: [-1.5, -1, -1], size: [3, 4, 1], paint: { side: (x, y) => ['#EA0A0A', '#EA0A0A', '#FFE000', '#1B7CF2'][y] } }] },
        leftWing: { at: [1.5, 16.94, -2.76], turn: [-0.6981, -Math.PI, 0], boxes: [{ from: [-0.5, 0, -1.5], size: [1, 5, 3], paint: wing }] },
        rightWing: { at: [-1.5, 16.94, -2.76], turn: [-0.6981, -Math.PI, 0], boxes: [{ from: [-0.5, 0, -1.5], size: [1, 5, 3], paint: wing }] },
        head: { at: [0, 15.69, -2.76], boxes: [
            { from: [-1, -1.5, -1], size: [2, 3, 2], paint: { side: over(red, pixelArt(['K.', 'W.', '..'], { K: '#0E0E0E', W: '#F1C3B4' })), top: red, front: pixelArt(['RR', 'WW', 'RR'], { R: '#EA0A0A', W: '#F1C3B4' }) } },
        ], parts: {
            crown: { at: [0, -2, -1], boxes: [{ from: [-1, -0.5, -2], size: [2, 1, 4], paint: { side: red } }] },
            beak: { at: [0, -0.5, -1.5], boxes: [{ from: [-0.5, -1, -0.5], size: [1, 2, 1], paint: '#17171A' }] },
            beakTip: { at: [0, -1.75, -2.45], boxes: [{ from: [-0.5, 0, -0.5], size: [1, 2, 1], paint: '#2B2B2F' }] },
            feather: { at: [0, -2.15, 0.15], turn: [-0.2214, 0, 0], boxes: [{ from: [0, -4, -2], size: [0, 5, 4], paint: { side: (x, y) => x >= 3 - y && x <= 5 - y || (y > 2 && x < 3) ? (y % 2 === 0 ? '#D00606' : '#EA0A0A') : null }, isTransparent: true }] },
        } },
        leftLeg: leg(1),
        rightLeg: leg(-1),
    })
    const middle = model.children[0]

    return {
        model,
        flies: true,
        animate: elapsed => {
            const angle = flapAngle(elapsed)
            joints.leftWing.rotation.z = 0.0873 + angle
            joints.rightWing.rotation.z = -0.0873 - angle
            middle.position.y = (FLOOR - angle * 0.3) / 16
        },
    }
}

const bee = (): Mob => {
    const [yellow, brown] = ['#F7CB52', '#713410']
    const band = (position: number) => position === 1 || position === 3 ? brown : position === 4 ? '#5A260A' : yellow
    const wing: BoxPaint = { side: (x, y) => (x + y) % 4 === 3 ? null : 'rgba(255, 255, 255, 0.85)' }
    const feet = (z: number): Part => ({ at: [0, 3.3333, z], turn: [Math.PI / 4, 0, 0], boxes: [{ from: [-1.5, 0, 0], size: [3, 1, 0], paint: { side: x => x === 1 ? null : '#2A1A1E' }, isTransparent: true }] })
    const antenna = (x: number): Part['boxes'] => [{ from: [x, -1.6667, -2.1633], size: [1, 2, 2], paint: { side: (column, row) => column === 0 || row === 0 ? '#2A1A1E' : null, front: () => '#2A1A1E' }, isTransparent: true }]
    const { model, joints } = createModel({
        bone: { at: [0, 19.6667, -1.8567], boxes: [...antenna(1)!, ...antenna(-2)!], parts: {
            body: { at: [0, 1.3333, 2.3567], boxes: [{ from: [-2, -2, -2.5], size: [4, 4, 5], paint: {
                side: (x, y) => grain(band(x), x, y, 0.05),
                top: (x, y) => grain(band(4 - y), x, y, 0.05),
                bottom: grained('#9A5B22', 0.06),
                front: over(grained(yellow, 0.04), pixelArt(['....', '....', 'C..C', 'K..K'], { C: '#79C3CE', K: '#241A2C' })),
                back: grained(brown, 0.06),
            } }], parts: { stinger: { at: [0, 0.5, 2.5], boxes: [{ from: [0, -0.5, 0], size: [0, 1, 1], paint: '#2A1A1E' }] } } },
            rightWing: { at: [-1, -0.6667, 0.8567], turn: [0.2182, 0, 0], boxes: [{ from: [-3, 0, 0], size: [3, 0, 3], paint: wing, isTransparent: true }] },
            leftWing: { at: [1, -0.6667, 0.8567], turn: [0.2182, 0, 0], boxes: [{ from: [0, 0, 0], size: [3, 0, 3], paint: wing, isTransparent: true }] },
            frontFeet: feet(1.8567), middleFeet: feet(2.8567), backFeet: feet(3.8567),
        } },
    })
    const height = joints.bone.position.y

    return {
        model,
        flies: true,
        animate: elapsed => {
            const ticks = elapsed * TICKS_PER_SECOND
            const flap = Math.cos(ticks * 120.32113 * Math.PI / 180) * Math.PI * 0.15
            const bob = Math.cos(ticks * 0.18)
            joints.rightWing.rotation.z = -flap
            joints.leftWing.rotation.z = flap
            joints.bone.rotation.x = 0.1 + bob * Math.PI * 0.025
            joints.bone.position.y = height + bob * 0.9 / 16
            joints.frontFeet.rotation.x = -bob * Math.PI * 0.1 + Math.PI / 8
            joints.backFeet.rotation.x = -bob * Math.PI * 0.05 + Math.PI / 4
        },
    }
}

const allay = (): Mob => {
    const skin = grained('#2CC6F5', 0.06)
    const arm: BoxPaint = { side: (x, y) => grain(y > 2 ? '#1FB4EE' : '#33C9F7', x, y, 0.05) }
    const wing: BoxPaint = { side: (x, y) => x + y < 10 && (y < 2 || (x + y) % 3 !== 0) ? 'rgba(70, 200, 245, 0.85)' : null }
    const { model, joints } = createModel({
        root: { at: [0, 23.5, 0], parts: {
            head: { at: [0, -3.99, 0], boxes: [{ from: [-2.5, -5, -2.5], size: [5, 5, 5], paint: { side: skin, top: grained('#5BEFFF', 0.04), front: over((x, y) => grain(y === 0 ? '#5BEFFF' : '#2CC6F5', x, y, 0.05), pixelArt(['.....', '.....', '.W.W.', '.W.W.', '.....'], { W: '#FFFFFF' })) } }] },
            body: { at: [0, -4, 0], boxes: [
                { from: [-1.5, 0, -1], size: [3, 4, 2], paint: { side: (x, y) => y > 2 && x === 1 ? null : grain(y < 2 ? '#2CC6F5' : '#3C93D8', x, y, 0.05) }, isTransparent: true },
                { from: [-1.3, 0.2, -0.8], size: [2.6, 4.6, 1.6], paint: { side: (x, y) => y > 3 && x % 2 === 0 ? null : grain('#2C63A6', x, y, 0.05) }, isTransparent: true },
            ], parts: {
                rightArm: { at: [-1.75, 0.5, 0], boxes: [{ from: [-0.75, -0.5, -1], size: [1, 4, 2], paint: arm }] },
                leftArm: { at: [1.75, 0.5, 0], boxes: [{ from: [-0.25, -0.5, -1], size: [1, 4, 2], paint: arm }] },
                rightWing: { at: [-0.5, 0, 0.6], boxes: [{ from: [0, 1, 0], size: [0, 5, 8], paint: wing, isTransparent: true }] },
                leftWing: { at: [0.5, 0, 0.6], boxes: [{ from: [0, 1, 0], size: [0, 5, 8], paint: wing, isTransparent: true }] },
            } },
        } },
    })
    const height = joints.root.position.y

    return {
        model,
        flies: true,
        animate: elapsed => {
            const ticks = elapsed * TICKS_PER_SECOND
            const flap = Math.cos(ticks * 20 * Math.PI / 180) * Math.PI * 0.15
            const bob = ticks * 9 * Math.PI / 180
            const armAngle = 0.43633232 - Math.cos(bob + Math.PI * 1.5) * Math.PI * 0.075
            joints.rightWing.rotation.set(0.43633232, Math.PI / 4 - flap, 0)
            joints.leftWing.rotation.set(0.43633232, -Math.PI / 4 + flap, 0)
            joints.leftArm.rotation.z = armAngle
            joints.rightArm.rotation.z = -armAngle
            joints.root.position.y = height - Math.cos(bob) * 0.25 / 16
        },
    }
}

const mobs: Record<string, () => Mob> = {
    allay,
    axolotl,
    bee,
    cat,
    chicken,
    fox: () => fox({ coat: '#E27C1F', shade: '#C9661B', belly: '#D8B79E', ears: '#0D0A10', paws: '#0D0A10', tailTip: '#F7F3EF', eyes: '#0D0A10' }),
    panda,
    parrot,
    rabbit,
    snow_fox: () => fox({ coat: '#F6F8EE', shade: '#DCE8DF', belly: '#D9E6DD', ears: '#2F5A62', paws: '#EEF3EA', tailTip: '#B4CCC2', eyes: '#37352A' }),
    wolf,
}

/**
 * Makes the model of a pet, or returns null if nobody drew it yet. It stands on the floor and looks to +z.
 */
export const createMob = (name: string): Mob | null => mobs[name]?.() ?? null
