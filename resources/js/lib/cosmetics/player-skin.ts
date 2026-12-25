// A part of skinview3d, which draws the player
import { inferModelType, loadImage, loadSkinToCanvas } from 'skinview-utils'
import type { ModelType } from 'skinview-utils'

export type PlayerSkin = {
    /** In the layout of a Minecraft skin file. */
    image: HTMLCanvasElement
    modelType: ModelType
}

/** The default skin of the game, from Mojang. The one of the MHF_Steve account has slim arms. */
const STEVE_URL = 'https://textures.minecraft.net/texture/31f477eb1a7beee631c2ca64d06f8f68fa93a3386d04452ab27f43acdf1b60cb'

let skin: Promise<PlayerSkin | null> | null = null

const loadSkin = async (url: string): Promise<PlayerSkin> => {
    const file = await loadImage(url)
    const image = document.createElement('canvas')
    loadSkinToCanvas(image, file)

    return { image, modelType: inferModelType(image) }
}

/** Gives all previews on the page the skin of this player, or of Steve for visitors without a player. Only the first call has an effect. */
export const usePlayerSkin = (playerUuid?: string | null): void => {
    const url = playerUuid ? `https://minotar.net/skin/${encodeURIComponent(playerUuid)}` : STEVE_URL
    skin ??= loadSkin(url).catch(error => {
        console.error('Unable to load the skin of the player for the previews.', error)

        return null
    })
}

/** Calls back once the skin is available, or never if the previews keep the one we draw. */
export const whenPlayerSkinLoads = (callback: (skin: PlayerSkin) => void): void => {
    void skin?.then(loaded => loaded && callback(loaded))
}
