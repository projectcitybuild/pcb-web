import type { Scene, Vector3 } from 'three'

/**
 * A published cosmetic, as the server defines it. `CosmeticSlot.php` has the settings of each slot.
 */
export type Cosmetic = {
    slot: App.Domains.Cosmetics.Data.CosmeticSlot
    name: string
    settings: Record<string, any>
}

/** Something to show in a preview. One unit is one block, and the floor is at y = 0. */
export type PreviewScene = {
    scene: Scene
    camera: {
        /** Where the camera looks. */
        target: Vector3
        distance: number
        /** Radians around the target. 0 looks at the face of the player. */
        yaw: number
        pitch: number
        /** Radians per second. */
        turnSpeed?: number
    }
    /** Seconds until the preview shows the effect well. A still picture is taken then. */
    stillAt: number
    update: (deltaSeconds: number, elapsedSeconds: number) => void
    /** Changes the settings while the preview runs. Returns false if only a new scene can show them. */
    change?: (settings: Cosmetic['settings']) => boolean
}

/** Always gives the same numbers, so a still preview always looks the same. */
export const createRandom = (seed = 1): (() => number) => {
    let state = seed

    return () => {
        state = (state + 0x6d2b79f5) | 0
        let value = Math.imul(state ^ (state >>> 15), 1 | state)
        value = (value + Math.imul(value ^ (value >>> 7), 61 | value)) ^ value

        return ((value ^ (value >>> 14)) >>> 0) / 4294967296
    }
}
