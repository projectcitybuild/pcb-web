import { Color, Sprite, SpriteMaterial, Vector3 } from 'three'
import type { Object3D, Texture } from 'three'
import { createPixelTexture, hash, pixelArt } from './pixels'
import type { PixelPainter } from './pixels'

type ParticleType = App.Domains.Cosmetics.Data.CosmeticParticle

/** The `particle` setting of a cosmetic. An aura has only the type and the colors. */
export type ParticleSettings = {
    type: ParticleType
    colors?: string[]
    count?: number
    spread?: number
    speed?: number
}

type Random = () => number

/** A number for each axis, or the same number for all. */
type PerAxis = [x: number, y: number, z: number]

/**
 * How one particle looks and moves. The units are those of the game: blocks, and ticks of 1/20 second. The numbers are
 * the same as in the Minecraft 26.2 client, so the effect is what players see.
 */
type Behavior = {
    /** One picture for each part of the life, or only one. */
    frames: PixelPainter[]
    lifetime: number
    /** Half of the width. */
    size: number
    velocity?: Vector3
    /** The part of the speed that stays after each tick. */
    friction?: number | PerAxis
    /** The speed down that each tick adds. */
    fall?: number
    color?: Color
    /** The color at the end of the life. */
    endColor?: Color
    /** The color that it gets fast in the second half of its life. */
    fadeColor?: Color
    fades?: boolean
    /** Whether the floor stops it. */
    collides?: boolean
    diesOnFloor?: boolean
    /** Moves to the feet of the player. */
    followsPlayer?: boolean
    /** Changes with the progress from 0 to 1. */
    scaleAt?: (progress: number) => number
    /** The distance from the start. The velocity has no effect then. */
    pathAt?: (progress: number) => Vector3
    /** Runs after each tick. */
    steer?: (velocity: Vector3, progress: number) => void
    /** Radians in each tick. */
    spin?: number
}

const CANVAS = 8
const frameNumbers = [7, 6, 5, 4, 3, 2, 1, 0]

/** A cloud of loose pixels, which gets smaller. */
const puffs = frameNumbers.map((frame): PixelPainter => (x, y) => {
    const distance = Math.hypot(x - 3.5, y - 3.5)

    return distance <= 0.8 + frame * 0.5 && (distance < 1 || hash(x + frame * 9, y) > 0.38) ? '#FFFFFF' : null
})
/** A round light. */
const glitters = frameNumbers.map((frame): PixelPainter => (x, y) =>
    Math.abs(x - 4) + Math.abs(y - 4) <= frame * 0.55 + 0.2 ? '#FFFFFF' : null)
/** A star that changes between straight and diagonal arms. */
const sparks = frameNumbers.map((frame): PixelPainter => (x, y) => {
    const [across, down] = [Math.abs(x - 4), Math.abs(y - 4)]
    const reach = Math.ceil(frame / 2)
    const isArm = frame % 2 === 1 ? Math.min(across, down) === 0 : across === down
    if (isArm && Math.max(across, down) <= reach) {
        return '#FFFFFF'
    }

    return across + down < reach ? '#B5B5B5' : null
})
const glow = pixelArt(['...o....', '...X....', '..oXo...', 'ooXXXoo.', '..oXo...', '...X....', '...o....', '........'], { X: '#FFFFFF', o: '#D2D2D2' })
const heart = pixelArt(['.LL..LL.', 'LHHLLRRD', 'LHLRRRRD', 'LLRRRRRD', '.LRRRRD.', '..RRRD..', '...DD...', '........'], { L: '#D83030', H: '#FF8585', R: '#A81C1C', D: '#861313' })
const note = pixelArt(['....Xo..', '....X.o.', '....X.d.', '....o...', '....o...', '....o...', '..Xoo...', '..odd...'], { X: '#C4C4C4', o: '#989898', d: '#5A5A5A' })
const flameShape = ['...A....', '...BA...', '...CB...', '...CB...', '..BCC...', '..CDCB..', '..CDDC..', '..BCCB..']
const flame = pixelArt(flameShape, { A: '#FF2A00', B: '#FF7A0A', C: '#FFD21A', D: '#FFF6CF' })
const soulFlame = pixelArt(flameShape, { A: '#04868A', B: '#08A6AA', C: '#62F2F8', D: '#FFFFFF' })
const copperFlame = pixelArt(flameShape, { A: '#1E8A3C', B: '#3CC45A', C: '#A6F59A', D: '#FFFFFF' })
/** A spark with four thin arms. */
const strike = pixelArt(['...o....', '...X....', '..oX....', 'oXXXXXo.', '...Xo...', '...X....', '...o....', '........'], { X: '#FFFFFF', o: '#BDBDBD' })
const greenStar = pixelArt(['........', '...G....', '...H....', '.GHLHG..', '...H....', '...G....', '........', '........'], { L: '#D9FFC2', H: '#6BE04B', G: '#2F9E2B' })
const shell = pixelArt(['..OOOO..', '.OWWWWO.', 'OWOOOWWO', 'OWOWOOWO', 'OWOWWOWO', 'OWWOOOWO', '.OWWWO..', '..OOO...'], { O: '#C9603F', W: '#F6DDBE' })
/** A small ring that opens and breaks up. */
const spells = frameNumbers.map((frame): PixelPainter => (x, y) => {
    const distance = Math.hypot(x - 3.5, y - 3.5)
    const radius = 3.6 - frame * 0.4
    if (Math.abs(distance - radius) < 0.6 && hash(x + frame * 5, y) > 0.3) {
        return '#FFFFFF'
    }

    return frame > 3 && distance < 1 ? '#D0D0D0' : null
})
/** A face that becomes thin smoke. */
const wisps = [
    ['..CCCC..', '.CWWWWC.', '.WDWWDW.', '.WDWWDW.', '.CWWWWC.', '..WDDW..', '..CWWC..', '...CC...'],
    ['...CC...', '..CWWC..', '.CWWWWC.', '.WDWWDW.', '.CWWWWC.', '..CDDC..', '...CC...', '...C....'],
    ['....C...', '...CC...', '..CWWC..', '..WDDW..', '..CWWC..', '...CC...', '....C...', '...C....'],
    ['...C....', '....C...', '...CC...', '..CWC...', '...CC...', '...C....', '....C...', '........'],
].map(rows => pixelArt(rows, { W: '#CFF6F5', C: '#6FC9CB', D: '#2B5C62' }))
const paleLeaves = ['#8C9389', '#7D857B', '#9BA198', '#6E766D'].map((color, index): PixelPainter => (x, y) => {
    const across = Math.abs(x - y + (index % 2))

    return across <= 2 && x + y > 1 && x + y < 13 ? (across === 0 ? '#5F665E' : color) : null
})
const petals = ['#F8BBDC', '#F2A8D0', '#E588BC', '#DF77B0'].map((color, index): PixelPainter => (x, y) => {
    const [column, row] = [Math.floor(x * 3 / CANVAS), Math.floor(y * 3 / CANVAS)]

    return (column === 0 && row === 0) || (column === 2 && row === 2 - index % 2) ? null : color
})
/** Letters of a language that we made up. */
const runes = [
    ['..XXX...', '..X.X...', '....X...', '..XXX...', '..X.....', '..X.X...', '........', '........'],
    ['..X.X...', '..X.X...', '..X.....', '..XXX...', '....X...', '....X...', '........', '........'],
    ['...X....', '........', '..XXX...', '..X.....', '..X.X...', '....X...', '........', '........'],
    ['..XXXX..', '.....X..', '..X..X..', '..X.....', '..XXXX..', '........', '........', '........'],
].map(rows => pixelArt(rows, { X: '#FFFFFF' }))

const between = (random: Random, limit: number): number => (random() * 2 - 1) * limit
const wholeBelow = (random: Random, limit: number): number => Math.floor(random() * limit)
const pick = <T>(random: Random, items: T[]): T => items[wholeBelow(random, items.length)]
const gray = (brightness: number) => new Color().setRGB(brightness, brightness, brightness, 'srgb')
const rgb = (red: number, green: number, blue: number) => new Color().setRGB(red, green, blue, 'srgb')

const usualSize = (random: Random): number => 0.1 * (random() * 0.5 + 0.5) * 2
const usualLifetime = (random: Random, ticks: number, least = 0.2): number => Math.floor(ticks / (random() * 0.8 + least))
const growsFast = (progress: number): number => Math.min(1, progress * 32)

/** Most particles of the game start to a random side and a bit up. */
const usualVelocity = (random: Random, motion = new Vector3()): Vector3 => {
    const velocity = new Vector3(between(random, 0.4), between(random, 0.4), between(random, 0.4)).add(motion)
    velocity.setLength((random() + random() + 1) * 0.15 * 0.4)
    velocity.y += 0.1

    return velocity
}

const flameBehavior = (random: Random, motion: Vector3, picture: PixelPainter, scale: number): Behavior => ({
    frames: [picture],
    lifetime: usualLifetime(random, 8) + 4,
    size: usualSize(random) * scale,
    velocity: usualVelocity(random).multiplyScalar(0.01).add(motion),
    friction: 0.96,
    scaleAt: progress => 1 - progress * progress * 0.5,
})

/** Starts away from its place, flies to it, and falls the last part. */
const flyingBehavior = (random: Random, motion: Vector3, picture: PixelPainter): Behavior => {
    const brightness = random() * 0.6 + 0.4

    return {
        frames: [picture],
        lifetime: 30 + wholeBelow(random, 10),
        size: 0.1 * (random() * 0.5 + 0.2),
        color: rgb(0.9 * brightness, 0.9 * brightness, brightness),
        pathAt: progress => motion.clone().multiplyScalar(1 - progress).setY(motion.y * (1 - progress) - progress ** 4 * 1.2),
    }
}

/** Without a speed, these move much less to the sides. */
const driftingVelocity = (random: Random, motion: Vector3): Vector3 => {
    const sideways = motion.x === 0 && motion.z === 0 ? 0.1 : 1

    return usualVelocity(random, new Vector3(0.5 - random(), motion.y, 0.5 - random()))
        .multiply(new Vector3(sideways, 0.2, sideways))
}

const behaviors: Record<ParticleType, (random: Random, motion: Vector3, colors: string[]) => Behavior> = {
    cherry_leaves: random => {
        const angle = random() * Math.PI / 3
        const turn = random() < 0.5 ? -1 : 1

        return {
            frames: [pick(random, petals)],
            lifetime: 300,
            size: random() < 0.5 ? 0.05 : 0.075,
            friction: 1,
            fall: 0.25 * 1.2 * 0.0025,
            collides: true,
            diesOnFloor: true,
            spin: turn * Math.PI / 6 / 20,
            steer: (velocity, progress) => {
                const push = 2 * progress ** 1.25 * 0.0025
                velocity.x += Math.cos(angle) * push
                velocity.z += Math.sin(angle) * push
            },
        }
    },
    cloud: (random, motion) => ({
        frames: puffs,
        lifetime: Math.floor(usualLifetime(random, 8, 0.3) * 2.5),
        size: usualSize(random) * 1.875,
        velocity: usualVelocity(random).multiplyScalar(0.1).add(motion),
        friction: 0.96,
        color: gray(1 - random() * 0.3),
        followsPlayer: true,
        scaleAt: growsFast,
    }),
    copper_fire_flame: (random, motion) => flameBehavior(random, motion, copperFlame, 1),
    dust: (random, motion, colors) => {
        const brightness = random() * 0.4 + 0.6
        const vary = (color: string) => {
            const { r, g, b } = new Color(color).getRGB({ r: 0, g: 0, b: 0 }, 'srgb')
            const channel = (value: number) => value * (random() * 0.2 + 0.8) * brightness

            return rgb(channel(r), channel(g), channel(b))
        }

        return {
            frames: puffs,
            lifetime: usualLifetime(random, 8),
            size: usualSize(random) * 0.75,
            velocity: usualVelocity(random, motion).multiplyScalar(0.1),
            friction: 0.96,
            color: vary(colors[0] ?? '#FFFFFF'),
            endColor: colors.length > 1 ? vary(colors[1]) : undefined,
            collides: true,
            scaleAt: growsFast,
        }
    },
    electric_spark: (random, motion) => ({
        frames: [glow],
        lifetime: 2 + wholeBelow(random, 2),
        size: usualSize(random) * 0.75,
        velocity: motion.multiplyScalar(0.25),
        friction: 0.96,
        color: rgb(1, 0.9, 1),
    }),
    enchant: (random, motion) => flyingBehavior(random, motion, pick(random, runes)),
    enchanted_hit: (random, motion) => {
        const brightness = random() * 0.3 + 0.6
        const lifetime = Math.max(1, usualLifetime(random, 6, 0.6))
        const [red, green, blue] = [brightness * 0.3, brightness * 0.8, brightness]

        return {
            frames: [strike],
            lifetime,
            size: usualSize(random) * 0.75,
            velocity: usualVelocity(random).multiplyScalar(0.1).add(motion.multiplyScalar(0.4)),
            friction: 0.7,
            fall: 0.04 * 0.5,
            color: rgb(red, green, blue),
            endColor: rgb(red, green * 0.96 ** lifetime, blue * 0.9 ** lifetime),
            scaleAt: growsFast,
        }
    },
    end_rod: (random, motion) => ({
        frames: glitters,
        lifetime: 60 + wholeBelow(random, 12),
        size: usualSize(random) * 0.75,
        velocity: motion,
        friction: 0.91,
        fall: 0.04 * 0.0125,
        fadeColor: new Color('#F2DEC9'),
        fades: true,
    }),
    firework: (random, motion) => ({
        frames: sparks,
        lifetime: 48 + wholeBelow(random, 12),
        size: usualSize(random) * 0.75,
        velocity: motion,
        friction: 0.91,
        fall: 0.04 * 0.1,
        fades: true,
        collides: true,
    }),
    glow: (random, motion) => ({
        frames: [glow],
        lifetime: usualLifetime(random, 8),
        size: usualSize(random) * 0.75,
        velocity: driftingVelocity(random, motion),
        friction: 0.96,
        color: random() < 0.5 ? rgb(0.6, 1, 0.8) : rgb(0.08, 0.4, 0.4),
    }),
    happy_villager: (random, motion) => ({
        frames: [greenStar],
        lifetime: usualLifetime(random, 20),
        size: usualSize(random) * (random() * 0.6 + 0.5),
        velocity: usualVelocity(random, motion).multiplyScalar(0.02),
        friction: 0.99,
    }),
    heart: random => ({
        frames: [heart],
        lifetime: 16,
        size: usualSize(random) * 1.5,
        velocity: usualVelocity(random).multiplyScalar(0.01).add(new Vector3(0, 0.1, 0)),
        friction: 0.86,
        scaleAt: growsFast,
    }),
    nautilus: (random, motion) => flyingBehavior(random, motion, shell),
    note: (random, motion) => {
        // The speed selects the color, so notes without speed are always green
        const channel = (offset: number) => Math.max(0, Math.sin((motion.x + offset) * Math.PI * 2) * 0.65 + 0.35)

        return {
            frames: [note],
            lifetime: 6,
            size: usualSize(random) * 1.5,
            velocity: usualVelocity(random).multiplyScalar(0.01).add(new Vector3(0, 0.2, 0)),
            friction: 0.66,
            color: rgb(channel(0), channel(1 / 3), channel(2 / 3)),
            collides: true,
            scaleAt: growsFast,
        }
    },
    pale_oak_leaves: random => {
        const period = (1000 + random() * 3000) * Math.PI / 180
        const turn = random() < 0.5 ? -1 : 1

        return {
            frames: [pick(random, paleLeaves)],
            lifetime: 300,
            size: random() < 0.5 ? 0.1 : 0.15,
            velocity: new Vector3(0, -0.021, 0),
            friction: 1,
            fall: 0.07 * 1.2 * 0.0025,
            collides: true,
            diesOnFloor: true,
            spin: turn * Math.PI / 6 / 20,
            steer: (velocity, progress) => {
                const push = 10 * progress * 0.0025
                velocity.x += Math.cos(progress * period) * push
                velocity.z += Math.sin(progress * period) * push
            },
        }
    },
    poof: (random, motion) => ({
        frames: puffs,
        lifetime: usualLifetime(random, 16) + 2,
        size: 0.1 * (random() * random() * 6 + 1),
        velocity: motion.add(new Vector3(between(random, 0.05), between(random, 0.05), between(random, 0.05))),
        friction: 0.9,
        fall: 0.04 * -0.1,
        color: gray(random() * 0.3 + 0.7),
        collides: true,
    }),
    portal: (random, motion) => {
        const brightness = random() * 0.6 + 0.4

        return {
            frames: [pick(random, puffs)],
            lifetime: 40 + wholeBelow(random, 10),
            size: 0.1 * (random() * 0.2 + 0.5),
            color: rgb(brightness * 0.9, brightness * 0.3, brightness),
            scaleAt: progress => 1 - (1 - progress) ** 2,
            // Starts above, and comes back to the place where the server put it
            pathAt: progress => {
                const distance = 1 + progress - 2 * progress * progress

                return motion.clone().multiplyScalar(distance).setY(motion.y * distance + 1 - progress)
            },
        }
    },
    reverse_portal: (random, motion) => {
        const brightness = random() * 0.6 + 0.4
        const lifetime = 60 + wholeBelow(random, 2)

        return {
            frames: [pick(random, puffs)],
            lifetime,
            size: 0.1 * (random() * 0.2 + 0.5) * 1.5,
            color: rgb(brightness * 0.9, brightness * 0.3, brightness),
            scaleAt: progress => 1 - progress / 1.5,
            // Goes faster and faster
            pathAt: progress => motion.clone().multiplyScalar(progress * progress * lifetime / 2),
        }
    },
    scrape: (random, motion) => ({
        frames: [glow],
        lifetime: 10 + wholeBelow(random, 30),
        size: usualSize(random) * 0.75,
        velocity: motion.multiplyScalar(0.01),
        friction: 0.96,
        color: random() < 0.5 ? rgb(0.29, 0.58, 0.51) : rgb(0.43, 0.77, 0.62),
    }),
    small_flame: (random, motion) => flameBehavior(random, motion, flame, 0.5),
    snowflake: (random, motion) => ({
        frames: puffs,
        lifetime: usualLifetime(random, 16) + 2,
        size: 0.1 * (random() * random() + 1),
        velocity: motion.add(new Vector3(between(random, 0.05), between(random, 0.05), between(random, 0.05))),
        friction: [0.95, 0.9, 0.95],
        fall: 0.04 * 0.225,
        color: rgb(0.923, 0.964, 0.999),
        collides: true,
    }),
    soul: (random, motion) => ({
        frames: wisps,
        lifetime: usualLifetime(random, 8) + 4,
        size: usualSize(random) * 1.5,
        velocity: usualVelocity(random).multiplyScalar(0.01).add(motion),
        friction: 0.96,
    }),
    soul_fire_flame: (random, motion) => flameBehavior(random, motion, soulFlame, 1),
    totem_of_undying: (random, motion) => ({
        frames: glitters,
        lifetime: 60 + wholeBelow(random, 12),
        size: usualSize(random) * 0.75,
        velocity: motion,
        friction: 0.6,
        fall: 0.04 * 1.25,
        color: random() < 0.25
            ? rgb(0.6 + random() * 0.2, 0.6 + random() * 0.3, random() * 0.2)
            : rgb(0.1 + random() * 0.2, 0.4 + random() * 0.3, random() * 0.2),
        fades: true,
        collides: true,
    }),
    wax_on: (random, motion) => ({
        frames: [glow],
        lifetime: 10 + wholeBelow(random, 30),
        size: usualSize(random) * 0.75,
        velocity: motion.multiply(new Vector3(0.005, 0.01, 0.005)),
        friction: 0.96,
        color: rgb(0.91, 0.55, 0.08),
    }),
    witch: (random, motion) => {
        const brightness = random() * 0.5 + 0.35

        return {
            frames: spells,
            lifetime: usualLifetime(random, 8),
            size: usualSize(random) * 0.75,
            velocity: driftingVelocity(random, motion),
            friction: 0.96,
            fall: 0.04 * -0.1,
            color: rgb(brightness, 0, brightness),
        }
    },
}

const TICKS_PER_SECOND = 20
/** More than any preview shows. Protects the page from settings that nobody tested. */
const MAX_PARTICLES = 500
/** Blocks from the middle. The camera sees nothing there. */
const MAX_DISTANCE = 14
const PLAYER_REACH = 2
const FLOOR_FRICTION = 0.7

/** All previews use the same pictures, so these are never disposed. */
const textures = new Map<PixelPainter, Texture>()

const textureOf = (painter: PixelPainter): Texture => {
    let texture = textures.get(painter)
    if (!texture) {
        texture = createPixelTexture(CANVAS, CANVAS, painter)
        textures.set(painter, texture)
    }

    return texture
}

type Particle = {
    sprite: Sprite
    behavior: Behavior
    start: Vector3
    previous: Vector3
    position: Vector3
    velocity: Vector3
    friction: Vector3
    age: number
    isStopped: boolean
}

/**
 * Shows the particles of one preview, with the same steps as the game.
 */
export class ParticleField {
    /** Where the player is. Some particles react to it. */
    readonly player = new Vector3()
    private particles: Particle[] = []
    private pendingTicks = 0

    constructor(
        private readonly parent: Object3D,
        private readonly random: Random,
        private readonly hasFloor: boolean,
    ) {}

    get isEmpty(): boolean {
        return this.particles.length === 0
    }

    /** Does the same as the client when the server sends a particle. */
    emit({ type, colors = [], count = 1, spread = 0, speed = 0 }: ParticleSettings, position: Vector3): void {
        const behaviorOf = behaviors[type]
        if (!behaviorOf) {
            return
        }

        for (let index = 0; index < count && this.particles.length < MAX_PARTICLES; index++) {
            const start = position.clone().add(this.randomVector().multiplyScalar(spread))
            const behavior = behaviorOf(this.random, this.randomVector().multiplyScalar(speed), colors)
            const { friction = 0.98 } = behavior
            const sprite = new Sprite(new SpriteMaterial({ transparent: true, alphaTest: 0.05 }))
            this.parent.add(sprite)

            const particle: Particle = {
                sprite,
                behavior,
                start,
                previous: start.clone(),
                position: start.clone(),
                velocity: behavior.velocity ?? new Vector3(),
                friction: Array.isArray(friction) ? new Vector3(...friction) : new Vector3(friction, friction, friction),
                age: 0,
                isStopped: false,
            }
            if (behavior.pathAt) {
                particle.position.add(behavior.pathAt(0))
                particle.previous.copy(particle.position)
            }
            this.particles.push(particle)
            this.draw(particle, 0)
        }
    }

    /**
     * @param wind Moves all particles, in blocks per second. It makes a player who stays in the middle look like they move.
     */
    update(deltaSeconds: number, wind: Vector3): void {
        const shift = wind.clone().multiplyScalar(deltaSeconds)
        this.particles.forEach(({ start, previous, position }) => [start, previous, position].forEach(it => it.add(shift)))

        this.pendingTicks += deltaSeconds * TICKS_PER_SECOND
        while (this.pendingTicks >= 1) {
            this.pendingTicks--
            this.particles = this.particles.filter(particle => {
                const isAlive = this.tick(particle)
                if (!isAlive) {
                    particle.sprite.removeFromParent()
                    particle.sprite.material.dispose()
                }

                return isAlive
            })
        }
        this.particles.forEach(particle => this.draw(particle, this.pendingTicks))
    }

    private tick(particle: Particle): boolean {
        const { behavior, start, previous, position, velocity } = particle
        if (particle.age++ >= behavior.lifetime || position.length() > MAX_DISTANCE) {
            return false
        }

        const progress = particle.age / behavior.lifetime
        previous.copy(position)
        if (behavior.pathAt) {
            position.copy(start).add(behavior.pathAt(progress))

            return true
        }

        velocity.y -= behavior.fall ?? 0
        behavior.steer?.(velocity, progress)
        if (!particle.isStopped) {
            position.add(velocity)
        }
        velocity.multiply(particle.friction)

        if (this.hasFloor && behavior.collides && position.y <= 0) {
            position.y = 0
            particle.isStopped = true
            velocity.multiplyScalar(FLOOR_FRICTION)

            return !behavior.diesOnFloor
        }
        if (behavior.followsPlayer && position.y > this.player.y && position.distanceTo(this.player) < PLAYER_REACH) {
            position.y += (this.player.y - position.y) * 0.2
            velocity.y *= 0.8
        }

        return true
    }

    /** @param partialTick The part of the next tick that is over, from 0 to 1. */
    private draw({ sprite, behavior, previous, position, age }: Particle, partialTick: number): void {
        const { frames, lifetime, size, color, endColor, fadeColor } = behavior
        const progress = Math.min(1, (age + partialTick) / lifetime)
        const { material } = sprite

        sprite.position.lerpVectors(previous, position, partialTick)
        sprite.scale.setScalar(size * 2 * (behavior.scaleAt?.(progress) ?? 1))
        material.map = textureOf(frames[Math.floor(Math.min(age, lifetime) * (frames.length - 1) / lifetime)])
        material.rotation = (behavior.spin ?? 0) * (age + partialTick)
        material.color.set(color ?? 0xffffff)
        if (endColor) {
            material.color.lerp(endColor, progress)
        }
        if (progress > 0.5) {
            material.opacity = behavior.fades ? 1.5 - progress : 1
            if (fadeColor) {
                material.color.lerp(fadeColor, 1 - 0.8 ** ((progress - 0.5) * lifetime))
            }
        }
    }

    /** Each axis has a normal distribution, as in the game. */
    private randomVector(): Vector3 {
        const normal = () => Math.sqrt(-2 * Math.log(1 - this.random())) * Math.cos(2 * Math.PI * this.random())

        return new Vector3(normal(), normal(), normal())
    }
}
