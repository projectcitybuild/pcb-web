import {
    AmbientLight, BackSide, BoxGeometry, Color, DirectionalLight, Fog, InstancedMesh, LinearFilter, LinearMipmapLinearFilter,
    Matrix4, Mesh, MeshBasicMaterial, MeshLambertMaterial, PlaneGeometry, RepeatWrapping, Scene, SphereGeometry,
} from 'three'
import { createRandom } from './cosmetic'
import { createPixelTexture, grain, grained } from './pixels'
import type { PixelPainter } from './pixels'

const SKY_COLOR = '#6FA2F7'
const HORIZON_COLOR = '#BBD5FC'

const VIEW_DISTANCE = 170
const SKY_RADIUS = 300

/** Clouds have flat cells, as in the game. */
const CLOUD_CELL = 12
const CLOUD_THICKNESS = 4
/** Blocks per second, as in the game. */
const CLOUD_SPEED = 0.6
/** The pattern repeats after this number of cells, so the clouds never end. */
const CLOUD_PATTERN = 24
const CLOUD_PATTERN_BLOCKS = CLOUD_PATTERN * CLOUD_CELL
/** Much lower than in the game, because the camera looks to the front and not up. */
const CLOUD_HEIGHT = 17

const createSky = (): Mesh => {
    const rows = 256
    const texture = createPixelTexture(1, rows, (_, y) => {
        // From 1 straight up to -1 straight down
        const height = Math.sin((0.5 - (y + 0.5) / rows) * Math.PI)

        return `#${new Color(HORIZON_COLOR).lerp(new Color(SKY_COLOR), Math.min(1, Math.max(0, height) * 3.5)).getHexString()}`
    })
    texture.magFilter = LinearFilter
    texture.minFilter = LinearFilter

    return new Mesh(
        new SphereGeometry(SKY_RADIUS, 16, 32),
        new MeshBasicMaterial({ map: texture, side: BackSide, fog: false, depthWrite: false }),
    )
}

/** Whether each cell of the pattern has a cloud. Large shapes come from cells that grow. */
const createCloudPattern = (): boolean[][] => {
    const random = createRandom(7)
    const cells = Array.from({ length: CLOUD_PATTERN }, () => Array.from({ length: CLOUD_PATTERN }, () => false))
    for (let cloud = 0; cloud < 20; cloud++) {
        let [x, z] = [random(), random()].map(value => Math.floor(value * CLOUD_PATTERN))
        for (let step = 0; step < 11; step++) {
            cells[x][z] = true
            const move = random() < 0.5 ? 1 : CLOUD_PATTERN - 1
            if (random() < 0.6) {
                x = (x + move) % CLOUD_PATTERN
            } else {
                z = (z + move) % CLOUD_PATTERN
            }
        }
    }

    return cells
}

const createClouds = (): InstancedMesh => {
    const positions: Matrix4[] = []
    createCloudPattern().forEach((column, x) => column.forEach((isCloud, z) => {
        // Three patterns one after the other, because the clouds move by up to one pattern
        for (let repeat = -1; isCloud && repeat <= 1; repeat++) {
            positions.push(new Matrix4().makeTranslation(
                (x + 0.5) * CLOUD_CELL - CLOUD_PATTERN_BLOCKS / 2,
                CLOUD_HEIGHT,
                (z + 0.5) * CLOUD_CELL - CLOUD_PATTERN_BLOCKS / 2 + repeat * CLOUD_PATTERN_BLOCKS,
            ))
        }
    }))

    // The game makes the sides and the bottom darker
    const materials = ['#E6EBF3', '#E6EBF3', '#FFFFFF', '#D3DBE8', '#F1F4F9', '#F1F4F9'].map(color => new MeshBasicMaterial({ color }))
    const clouds = new InstancedMesh(new BoxGeometry(CLOUD_CELL, CLOUD_THICKNESS, CLOUD_CELL), materials, positions.length)
    positions.forEach((position, index) => clouds.setMatrixAt(index, position))
    // The size of the first cell says nothing about the others
    clouds.frustumCulled = false

    return clouds
}

/** One picture is this wide, so visitors don't see that it repeats. */
const GROUND_PICTURE_BLOCKS = 8

const GROUND_PICTURE_PIXELS = GROUND_PICTURE_BLOCKS * 16

const WATER_COLORS = ['#2C58B4', '#3161C0', '#386BCD', '#4A7FDD']

/** Bent waves. All of them fit into the picture a whole number of times, so the picture has no visible border. */
const water: PixelPainter = (x, y) => {
    const [across, down] = [x, y].map(pixel => pixel / GROUND_PICTURE_PIXELS * Math.PI * 2)
    const height = Math.sin(down * 9 + Math.sin(across * 3) * 1.8)
        + Math.sin(across * 4 + down * 5 + Math.sin(down * 2) * 2)
        + Math.sin(across * 7 - down * 3)
    const shade = Math.floor((height + 3) / 6 * WATER_COLORS.length)

    return grain(WATER_COLORS[Math.min(shade, WATER_COLORS.length - 1)], x, y, 0.05)
}

const grounds = {
    grass: grained('#5E7F3A', 0.2),
    ocean: water,
}

/** Reaches up to the horizon. */
const createGround = (kind: keyof typeof grounds): Mesh<PlaneGeometry, MeshLambertMaterial> => {
    const blocks = VIEW_DISTANCE * 2
    const texture = createPixelTexture(GROUND_PICTURE_PIXELS, GROUND_PICTURE_PIXELS, grounds[kind])
    texture.wrapS = RepeatWrapping
    texture.wrapT = RepeatWrapping
    texture.repeat.set(blocks / GROUND_PICTURE_BLOCKS, blocks / GROUND_PICTURE_BLOCKS)
    // Without smaller versions of the picture, the far ground flickers
    texture.minFilter = LinearMipmapLinearFilter
    texture.anisotropy = 8
    const ground = new Mesh(new PlaneGeometry(blocks, blocks), new MeshLambertMaterial({ map: texture }))
    ground.rotation.x = -Math.PI / 2

    return ground
}

export type World = {
    scene: Scene
    /**
     * @param distance How many blocks the player moved to the front. The world moves back, and the player stays in the middle.
     */
    update: (elapsedSeconds: number, distance?: number) => void
}

/**
 * Makes the sky, the clouds, the light and the ground around a preview.
 *
 * @param altitude Blocks between the player and the ground. Players who fly are above an ocean.
 */
export const createWorld = (altitude = 0): World => {
    const scene = new Scene()
    scene.fog = new Fog(HORIZON_COLOR, 60, VIEW_DISTANCE)
    const sun = new DirectionalLight(0xffffff, 2)
    sun.position.set(1.5, 3, 2.5)
    const clouds = createClouds()
    const ground = createGround(altitude > 0 ? 'ocean' : 'grass')
    ground.position.y = -altitude
    scene.add(new AmbientLight(0xffffff, 1.9), sun, createSky(), clouds, ground)

    return {
        scene,
        update: (elapsedSeconds, distance = 0) => {
            clouds.position.z = -(elapsedSeconds * CLOUD_SPEED + distance) % CLOUD_PATTERN_BLOCKS
            // The top of the picture is at the back, so a smaller offset moves the picture back
            ground.material.map?.offset.setY(-distance / GROUND_PICTURE_BLOCKS % 1)
        },
    }
}
