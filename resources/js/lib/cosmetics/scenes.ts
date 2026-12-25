import { Group, InstancedMesh, Mesh, Vector3 } from 'three'
import type { Object3D } from 'three'
import { createRandom } from './cosmetic'
import type { Cosmetic, PreviewScene } from './cosmetic'
import { createArrow, createTarget } from './models/arrow'
import { createItem } from './models/items'
import { createMob } from './models/mobs'
import { animatePlayer, createPlayer, poseGliding } from './models/player'
import type { PlayerModel } from './models/player'
import { ParticleField } from './particles'
import type { ParticleSettings } from './particles'
import { createWorld } from './world'

/** PCBridge shows the effects every second tick. */
const SECONDS_PER_FRAME = 0.1
const STILL = new Vector3()

/** Calls `emit` for each frame of the game, however fast the browser draws. */
const everyGameFrame = (emit: (frame: number) => void) => {
    let frame = 0

    return (elapsedSeconds: number) => {
        while (frame * SECONDS_PER_FRAME <= elapsedSeconds) {
            emit(frame++)
        }
    }
}

type Movement = {
    pose: (player: PlayerModel, elapsedSeconds: number) => void
    /** Blocks per second, as in the game. */
    speed: number
    hasElytra?: boolean
    /** Blocks between the player and the ground. White trails are easy to see on the water. */
    altitude: number
    camera: PreviewScene['camera']
}

const WALKING_SPEED = 4.317
const FLYING_SPEED = 10.92
/** A slow glide. Faster players leave larger gaps in their trail. */
const GLIDING_SPEED = 12

const movements: Record<'trail' | 'flight_trail' | 'elytra_trail', Movement> = {
    trail: {
        pose: (player, elapsed) => animatePlayer(player, elapsed, WALKING_SPEED),
        speed: WALKING_SPEED,
        altitude: 0,
        camera: { target: new Vector3(0, 0.75, -1), distance: 5.4, yaw: 1.15, pitch: 0.13 },
    },
    flight_trail: {
        pose: (player, elapsed) => animatePlayer(player, elapsed, FLYING_SPEED),
        speed: FLYING_SPEED,
        altitude: 14,
        camera: { target: new Vector3(0, 0.75, -1.3), distance: 6, yaw: 1.15, pitch: 0.2 },
    },
    elytra_trail: {
        pose: poseGliding,
        speed: GLIDING_SPEED,
        altitude: 14,
        hasElytra: true,
        camera: { target: new Vector3(0, -0.2, -0.2), distance: 7.4, yaw: 0.95, pitch: 0.4 },
    },
}

/** PCBridge shows a trail just above the position of the player, which is at the feet. */
const TRAIL_POSITION = new Vector3(0, 0.15, 0)

const createTrail = (slot: keyof typeof movements, settings: { particle: ParticleSettings }): PreviewScene => {
    const { pose, speed, hasElytra, altitude, camera } = movements[slot]
    const world = createWorld(altitude)
    const { scene } = world
    const player = createPlayer({ hasElytra })
    scene.add(player.root)

    const particles = new ParticleField(scene, createRandom(), altitude === 0)
    let { particle } = settings
    const emit = everyGameFrame(() => particles.emit(particle, TRAIL_POSITION))
    const wind = new Vector3(0, 0, -speed)

    return {
        scene,
        camera,
        stillAt: 2,
        update: (delta, elapsed) => {
            pose(player, elapsed)
            world.update(elapsed, elapsed * speed)
            particles.update(delta, wind)
            emit(elapsed)
        },
        change: next => {
            particle = next.particle

            return true
        },
    }
}

/** Radians per block. */
const ARROW_TURN = 1.2

type ArrowShape = {
    /** Blocks between two steps along the path. */
    spacing: number
    /** Positions to the side of the path and up from it. */
    around: (distance: number) => [side: number, up: number][]
}

const aroundPath = (count: number, radius: number, angle: number): [number, number][] =>
    Array.from({ length: count }, (_, index) => {
        const turn = angle + index * 2 * Math.PI / count

        return [Math.cos(turn) * radius, Math.sin(turn) * radius]
    })

/** The same positions as `ArrowShape` in PCBridge. */
const arrowShapes: Record<string, ArrowShape> = {
    line: { spacing: 0.5, around: () => [[0, 0]] },
    spiral: { spacing: 0.45, around: distance => aroundPath(1, 0.35, distance * ARROW_TURN) },
    helix: { spacing: 0.9, around: distance => aroundPath(2, 0.35, distance * ARROW_TURN) },
    rings: { spacing: 2, around: () => aroundPath(5, 0.6, 0) },
}

type ArrowSettings = { particle: ParticleSettings, shape: string, impact: ParticleSettings }

/** Blocks per second. A third of a real shot, so visitors can see the particles. */
const ARROW_SPEED = 20
/** The height of the bullseye. */
const ARROW_HEIGHT = 1.5
/** In frames of the game. */
const ARROW_FLIGHT_FRAMES = 18
const ARROW_FLIGHT_SECONDS = ARROW_FLIGHT_FRAMES * SECONDS_PER_FRAME
const ARROW_FLIGHT_BLOCKS = ARROW_FLIGHT_SECONDS * ARROW_SPEED
/** Between the end of the last particle and the next shot. */
const ARROW_PAUSE_SECONDS = 1.5
/** From the middle of the arrow to the front of the target it's stuck in. */
const TARGET_DISTANCE = 0.4
/** PCBridge shows the burst this far before the surface. */
const IMPACT_DISTANCE = 0.25

const createArrowEffect = (initial: ArrowSettings): PreviewScene => {
    const world = createWorld()
    const { scene } = world
    const arrow = createArrow()
    arrow.position.y = ARROW_HEIGHT
    const target = createTarget()
    scene.add(arrow, target)

    const particles = new ParticleField(scene, createRandom(), true)
    // There is no player that could attract the particles
    particles.player.set(0, -100, 0)
    let settings = initial
    let shots = 0
    let shotAt = 0
    let lastParticleAt = 0
    /** Blocks since the shot. The arrow stays in the middle, and everything else moves. */
    let flown = 0

    const shoot = () => everyGameFrame(frame => {
        if (frame < 1 || frame > ARROW_FLIGHT_FRAMES) {
            return
        }
        const { spacing, around } = arrowShapes[settings.shape] ?? arrowShapes.line
        const to = frame / ARROW_FLIGHT_FRAMES * ARROW_FLIGHT_BLOCKS
        const from = (frame - 1) / ARROW_FLIGHT_FRAMES * ARROW_FLIGHT_BLOCKS
        for (let step = Math.floor(from / spacing) + 1; step * spacing <= to; step++) {
            around(step * spacing).forEach(([toSide, toUp]) =>
                // The side is to the right of the arrow, which is -x
                particles.emit(settings.particle, new Vector3(-toSide, ARROW_HEIGHT + toUp, step * spacing - flown)))
        }
        if (frame === ARROW_FLIGHT_FRAMES) {
            particles.emit(settings.impact, new Vector3(0, ARROW_HEIGHT, TARGET_DISTANCE - IMPACT_DISTANCE))
        }
    })
    let emit = shoot()

    return {
        scene,
        camera: { target: new Vector3(0, ARROW_HEIGHT - 0.15, -0.9), distance: 5.2, yaw: 1.9, pitch: 0.16 },
        stillAt: ARROW_FLIGHT_SECONDS + 0.15,
        update: (delta, elapsed) => {
            if (!particles.isEmpty || elapsed - shotAt < ARROW_FLIGHT_SECONDS) {
                lastParticleAt = elapsed
            } else if (elapsed - lastParticleAt >= ARROW_PAUSE_SECONDS) {
                emit = shoot()
                shots++
                shotAt = elapsed
                flown = 0
            }

            const previous = flown
            flown = Math.min(elapsed - shotAt, ARROW_FLIGHT_SECONDS) * ARROW_SPEED
            world.update(elapsed, shots * ARROW_FLIGHT_BLOCKS + flown)
            target.position.z = ARROW_FLIGHT_BLOCKS - flown + TARGET_DISTANCE
            particles.update(delta, delta > 0 ? new Vector3(0, 0, (previous - flown) / delta) : STILL)
            emit(elapsed - shotAt)
        },
        change: next => {
            settings = next as ArrowSettings

            return true
        },
    }
}

const HEAD_HEIGHT = 1.9

const circle = (angle: number, radius: number, height: number) =>
    new Vector3(Math.cos(angle) * radius, height, Math.sin(angle) * radius)

/** The distance from the middle of the back, and the height. */
const wingEdge = [[0.15, 1.3], [0.5, 1.75], [1.15, 2], [1.1, 1.5], [0.8, 1.1], [0.5, 0.75], [0.15, 1]]
const WING_Z = -0.3
const ATOM_RADIUS = 0.95
const ATOM_TILT = Math.PI / 3
const thirds = [0, 1, 2].map(index => index * 2 * Math.PI / 3)

/** The same positions as `AuraShape` in PCBridge. */
const auraShapes: Record<string, (angle: number) => Vector3[]> = {
    ring: angle => [circle(angle, 0.9, 0.15), circle(angle + Math.PI, 0.9, 0.15)],
    helix: angle => {
        const height = angle / (2 * Math.PI) % 1 * HEAD_HEIGHT

        return [circle(angle, 0.8, height), circle(angle + Math.PI, 0.8, height)]
    },
    halo: angle => thirds.map(offset => circle(angle + offset, 0.35, HEAD_HEIGHT + 0.2)),
    orbit: angle => [circle(angle, 1, 1.1 + Math.sin(angle / 2) * 0.5)],
    wings: angle => {
        const position = angle / Math.PI % 1 * wingEdge.length
        const [fromX, fromY] = wingEdge[Math.floor(position)]
        const [toX, toY] = wingEdge[(Math.floor(position) + 1) % wingEdge.length]
        const part = position % 1
        const [x, y] = [fromX + (toX - fromX) * part, fromY + (toY - fromY) * part]

        return [new Vector3(x, y, WING_Z), new Vector3(-x, y, WING_Z)]
    },
    crown: angle => thirds.map(offset => {
        const turn = angle * 1.3 + offset

        return circle(turn, 0.33, HEAD_HEIGHT + 0.1 + Math.abs(Math.sin(turn * 2.5)) * 0.25)
    }),
    vortex: angle => {
        const progress = angle / (2 * Math.PI) % 1

        return thirds.map(offset => circle(angle * 2 + offset, 0.25 + progress * 0.75, progress * 2.1))
    },
    spiral: angle => {
        const progress = angle / (2 * Math.PI) % 1

        return thirds.map(offset => circle(angle / 2 + offset, 0.2 + progress * 1.2, 0.15))
    },
    atom: angle => thirds.map(direction => {
        const along = Math.cos(angle * 1.5 + direction) * ATOM_RADIUS
        const across = Math.sin(angle * 1.5 + direction) * ATOM_RADIUS

        return new Vector3(
            Math.cos(direction) * along - Math.sin(direction) * Math.cos(ATOM_TILT) * across,
            1 + Math.sin(ATOM_TILT) * across,
            Math.sin(direction) * along + Math.cos(direction) * Math.cos(ATOM_TILT) * across,
        )
    }),
}
const AURA_STEP = 0.35

const createAura = (settings: { particle: ParticleSettings, shape: string }): PreviewScene => {
    const world = createWorld()
    const { scene } = world
    const player = createPlayer()
    scene.add(player.root)
    const particles = new ParticleField(scene, createRandom(), true)
    const positions = auraShapes[settings.shape] ?? auraShapes.ring
    let { particle } = settings
    const emit = everyGameFrame(frame => {
        positions(frame * AURA_STEP).forEach(position => particles.emit(particle, position))
    })

    return {
        scene,
        camera: { target: new Vector3(0, 1.1, 0), distance: 4.7, yaw: settings.shape === 'wings' ? Math.PI - 0.6 : 0.45, pitch: 0.14 },
        stillAt: 2.5,
        update: (delta, elapsed) => {
            world.update(elapsed)
            animatePlayer(player, elapsed, 0)
            particles.update(delta, STILL)
            emit(elapsed)
        },
        change: next => {
            particle = next.particle

            return next.shape === settings.shape
        },
    }
}

const TELEPORT_SECONDS = 4

const createTeleport = (settings: { particle: ParticleSettings }): PreviewScene => {
    const world = createWorld()
    const { scene } = world
    const player = createPlayer()
    scene.add(player.root)
    const particles = new ParticleField(scene, createRandom(), true)
    const places = [new Vector3(-1.1, 0, 0), new Vector3(1.1, 0, 0)]
    let teleports = 0
    let { particle } = settings

    return {
        scene,
        camera: { target: new Vector3(0, 0.95, 0), distance: 5.3, yaw: 0, pitch: 0.12 },
        // Some particles live for only two ticks
        stillAt: TELEPORT_SECONDS * 0.5 + 0.1,
        update: (delta, elapsed) => {
            world.update(elapsed)
            particles.update(delta, STILL)
            // The first one comes sooner, so visitors don't wait for it
            const due = Math.floor(elapsed / TELEPORT_SECONDS + 0.5)
            if (due > teleports) {
                teleports = due
                // The game shows the effect at both places
                places.forEach(place => particles.emit(particle, place.clone().setY(1)))
            }
            player.root.position.copy(places[teleports % 2])
            particles.player.copy(player.root.position)
            animatePlayer(player, elapsed, 0)
        },
        change: next => {
            particle = next.particle

            return true
        },
    }
}

/** The game shows a block on a head with 10/16 of its size. */
const HAT_SCALE = 0.625
/** A flat item stands at the back of the head. From the `head` transform of `item/generated` in the game. */
const FLAT_HAT_POSITION = new Vector3(0, 13 / 16, -7 / 16)

const createHat = (settings: { item: string }): PreviewScene | null => {
    const hat = createItem(settings.item)
    if (!hat) {
        return null
    }

    const world = createWorld()
    const { scene } = world
    const player = createPlayer()
    // The head uses pixels, and the item uses blocks
    const holder = new Group()
    holder.scale.setScalar(16 * HAT_SCALE)
    holder.position.y = 4
    holder.add(hat.model)
    if (hat.isFlat) {
        hat.model.position.copy(FLAT_HAT_POSITION)
    }
    player.player.skin.head.add(holder)
    scene.add(player.root)

    return {
        scene,
        camera: { target: new Vector3(0, 1.6, 0), distance: 3.2, yaw: 0.5, pitch: 0.12, turnSpeed: 0.5 },
        stillAt: 0,
        update: (_, elapsed) => {
            world.update(elapsed)
            animatePlayer(player, elapsed, 0)
        },
    }
}

/** PCBridge puts a new pet one block away on both axes. */
const PET_DISTANCE = Math.SQRT2
const PET_HOVER_HEIGHT = 1.4

const createPet = (settings: { mob: string }): PreviewScene | null => {
    const pet = createMob(settings.mob)
    if (!pet) {
        return null
    }

    const world = createWorld()
    const { scene } = world
    const player = createPlayer()
    player.root.position.set(PET_DISTANCE / 2, 0, 0)
    player.root.rotation.y = -0.2
    pet.model.position.set(-PET_DISTANCE / 2, 0, 0)
    // Pets look at their owner
    pet.model.rotation.y = Math.PI / 2
    scene.add(player.root, pet.model)

    return {
        scene,
        camera: { target: new Vector3(0.05, pet.flies ? 1 : 0.85, 0), distance: 4.5, yaw: 0.6, pitch: 0.14 },
        stillAt: 0.3,
        update: (_, elapsed) => {
            world.update(elapsed)
            animatePlayer(player, elapsed, 0)
            pet.animate(elapsed)
            pet.model.position.y = pet.flies ? PET_HOVER_HEIGHT : 0
        },
    }
}

/**
 * Makes a 3D preview, or returns null if this page can't draw the cosmetic. That happens when an item, a mob or a slot
 * is newer than the drawings in `models`.
 */
export const createPreviewScene = ({ slot, settings }: Cosmetic): PreviewScene | null => {
    switch (slot) {
        case 'trail':
        case 'flight_trail':
        case 'elytra_trail':
            return createTrail(slot, settings as Parameters<typeof createTrail>[1])
        case 'arrow':
            return createArrowEffect(settings as ArrowSettings)
        case 'aura':
            return createAura(settings as Parameters<typeof createAura>[0])
        case 'teleport':
            return createTeleport(settings as Parameters<typeof createTeleport>[0])
        case 'hat':
            return createHat(settings as Parameters<typeof createHat>[0])
        case 'pet':
            return createPet(settings as Parameters<typeof createPet>[0])
        default:
            return null
    }
}

/** Releases the memory of the graphics card. The textures of particles are shared, so they stay. */
export const disposePreviewScene = ({ scene }: PreviewScene): void => {
    scene.traverse((object: Object3D) => {
        if (!(object instanceof Mesh)) {
            return
        }
        object.geometry.dispose()
        if (object instanceof InstancedMesh) {
            object.dispose()
        }
        const materials = Array.isArray(object.material) ? object.material : [object.material]
        materials.forEach(material => {
            material.map?.dispose()
            material.dispose()
        })
    })
}
