import type { Cosmetic } from '@/lib/cosmetics/cosmetic'
import { usePlayerSkin } from '@/lib/cosmetics/player-skin'
import { PreviewStage } from '@/lib/cosmetics/stage'
import { createTextPreview } from '@/lib/cosmetics/text-preview'

/** How far outside the window a preview starts to load. */
const LOAD_MARGIN = '300px'

const createFallback = (): HTMLElement => {
    const message = document.createElement('p')
    message.textContent = 'No preview for this one yet'

    return message
}

/**
 * Shows how the cosmetic of the element looks. The shop has many of them, so each one only uses memory near the window.
 */
export const mountCosmeticPreview = (container: HTMLElement): void => {
    const canvas = container.querySelector<HTMLCanvasElement>('[data-preview-canvas]')
    const text = container.querySelector<HTMLElement>('[data-preview-text]')

    if (!canvas || !text) {
        throw new Error('The cosmetic preview is missing required markup.')
    }

    const cosmetic: Cosmetic = JSON.parse(container.dataset.cosmetic!)
    let stage: PreviewStage | null = null

    const showText = (content: HTMLElement): void => {
        canvas.hidden = true
        text.hidden = false
        text.replaceChildren(content)
    }

    const load = (): void => {
        if (!canvas.hidden) {
            const textPreview = createTextPreview(cosmetic)
            if (textPreview) {
                showText(textPreview)

                return
            }

            usePlayerSkin(container.closest<HTMLElement>('[data-player-uuid]')?.dataset.playerUuid)

            // A browser without WebGL can still show the text previews
            try {
                stage ??= new PreviewStage(canvas)
                if (!stage.show(cosmetic)) {
                    showText(createFallback())
                }
            } catch (error) {
                console.error('Unable to show the 3D preview of a cosmetic.', error)
                showText(createFallback())
            }
        }
    }

    new IntersectionObserver(entries => {
        if (entries.at(-1)?.isIntersecting) {
            load()
        } else {
            stage?.clear()
        }
    }, { rootMargin: LOAD_MARGIN }).observe(container)
}
