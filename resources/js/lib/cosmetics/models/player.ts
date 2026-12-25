import { Group } from 'three'
import { PlayerObject } from 'skinview3d'
import { createPixelTexture, grain, toPixelTexture } from '../pixels'
import type { PixelPainter } from '../pixels'
import { whenPlayerSkinLoads } from '../player-skin'

/** The game draws players a bit smaller than blocks, which have 16 pixels. */
const PIXEL = 0.9375 / 16

const SKIN = '#AA7259'
const HAIR = '#2F200D'
const SHIRT = '#00A8A8'
const TROUSERS = '#463AA5'
const SHOES = '#4A4A4A'

/**
 * Draws a skin with the colors of Steve in the layout of a Minecraft skin file. Previews show it until the real skin
 * loads, or if that fails. We draw it because the skins of the game belong to Mojang.
 */
const paintSkin: PixelPainter = (x, y) => {
    const isIn = (left: number, top: number, width: number, height: number) =>
        x >= left && x < left + width && y >= top && y < top + height

    // The face, and the rest of the head
    if (isIn(8, 8, 8, 8)) {
        const [column, row] = [x - 8, y - 8]
        if (row < 2 || (row === 2 && (column === 0 || column === 7))) {
            return grain(HAIR, x, y)
        }
        if (row === 4 && [1, 6].includes(column)) {
            return '#FFFFFF'
        }
        if (row === 4 && [2, 5].includes(column)) {
            return '#523D89'
        }
        if (row === 6 && column > 2 && column < 5) {
            return '#6A4030'
        }

        return grain(SKIN, x, y, 0.04)
    }
    if (isIn(0, 0, 32, 16)) {
        return isIn(16, 0, 8, 8) || (y > 12 && (isIn(4, 8, 4, 8) || isIn(16, 8, 4, 8))) ? grain(SKIN, x, y, 0.04) : grain(HAIR, x, y)
    }
    // The body
    if (isIn(16, 16, 24, 16)) {
        return y === 20 && x > 21 && x < 26 ? grain(SKIN, x, y, 0.04) : grain(SHIRT, x, y, 0.06)
    }
    // The arms
    if (isIn(40, 16, 16, 16) || isIn(32, 48, 16, 16)) {
        const row = y % 16

        return row >= 4 && row < 8 || (row < 4 && x % 16 >= 4 && x % 16 < 12 && x % 48 < 48 && (x - 40 < 8 && x >= 40 || x >= 36 && x < 40))
            ? grain(SHIRT, x, y, 0.06)
            : grain(SKIN, x, y, 0.04)
    }
    // The legs
    if (isIn(0, 16, 16, 16) || isIn(16, 48, 16, 16)) {
        return grain(y % 16 > 12 || (y % 16 < 4 && x % 16 >= 8) ? SHOES : TROUSERS, x, y, 0.08)
    }

    return null
}

/** Only one side of each wing has a picture. The wing gets narrow at the tip. */
const paintElytra: PixelPainter = (x, y) => {
    const [column, row] = [x - 36, y - 2]
    if (column < 0 || column > 9 || row < 0 || row > 19) {
        return null
    }
    const isWing = column >= Math.max(0, (row - 8) * 0.35) && column <= Math.min(9, 6 + row * 0.6)

    return isWing ? grain(row < 9 ? '#5A6672' : '#77889A', x, y, 0.08) : null
}

export type PlayerModel = {
    /** The feet are at the origin, and the player looks to +z. */
    root: Group
    player: PlayerObject
}

export const createPlayer = ({ hasElytra = false } = {}): PlayerModel => {
    const player = new PlayerObject()
    player.skin.map = createPixelTexture(64, 64, paintSkin)
    player.skin.modelType = 'default'
    player.skin.setOuterLayerVisible(false)
    whenPlayerSkinLoads(({ image, modelType }) => {
        player.skin.map?.dispose()
        player.skin.map = toPixelTexture(image)
        player.skin.modelType = modelType
        player.skin.setOuterLayerVisible(true)
    })
    player.backEquipment = null
    player.ears.visible = false
    if (hasElytra) {
        player.elytra.map = createPixelTexture(64, 32, paintElytra)
        player.backEquipment = 'elytra'
    }
    player.scale.setScalar(PIXEL)
    player.position.y = 16 * PIXEL

    const root = new Group()
    root.add(player)

    return { root, player }
}

/**
 * Moves the arms and the legs with the numbers of the game.
 *
 * @param blocksPerSecond How fast the player moves. 0 only breathes.
 */
export const animatePlayer = ({ player }: PlayerModel, elapsedSeconds: number, blocksPerSecond: number): void => {
    const { skin } = player
    const ticks = elapsedSeconds * 20
    const speed = Math.min(1, blocksPerSecond / 20 * 4)
    const swing = Math.cos(ticks * speed * 0.6662) * speed
    const lift = Math.cos(ticks * 0.09) * 0.05 + 0.05
    const sway = Math.sin(ticks * 0.067) * 0.05

    skin.rightLeg.rotation.x = swing * 1.4
    skin.leftLeg.rotation.x = -swing * 1.4
    skin.rightArm.rotation.x = -swing + sway
    skin.leftArm.rotation.x = swing - sway
    skin.leftArm.rotation.z = lift
    skin.rightArm.rotation.z = -lift
}

/** Lies in the air, with the face to the front and open wings. */
export const poseGliding = (model: PlayerModel, elapsedSeconds: number): void => {
    const { root, player } = model
    animatePlayer(model, elapsedSeconds, 0)
    // The game turns the player around the feet
    root.rotation.x = Math.PI / 2
    player.skin.head.rotation.x = -Math.PI / 4
    // The order of the game: the wings tilt first, and then open. Thus the tips are higher than the shoulders
    player.elytra.rightWing.rotation.order = 'ZYX'
    player.elytra.leftWing.rotation.set(0.34906585, 0, Math.PI / 2, 'ZYX')
    player.elytra.updateRightWing()
}
