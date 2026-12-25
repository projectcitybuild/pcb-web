import { PerspectiveCamera, WebGLRenderer } from 'three'
import type { Cosmetic, PreviewScene } from './cosmetic'
import { whenPlayerSkinLoads } from './player-skin'
import { createPreviewScene, disposePreviewScene } from './scenes'

/** Longer steps happen when the tab was in the background. */
const MAX_STEP_SECONDS = 0.1
const MAX_PIXEL_RATIO = 2
const MAX_PITCH = 1.2

/**
 * Draws all previews on a page with one WebGL context, because browsers permit only about 16. Each preview has a 2D
 * canvas that gets a copy of the picture.
 */
class SharedRenderer {
    private readonly renderer = new WebGLRenderer({ antialias: true, alpha: true })
    private readonly camera = new PerspectiveCamera(35, 1, 0.1, 400)
    private readonly visibleStages = new Set<PreviewStage>()
    private previousTime = 0
    private isRunning = false

    constructor() {
        this.renderer.setPixelRatio(1)
        this.renderer.setClearColor(0x000000, 0)
    }

    show(stage: PreviewStage): void {
        this.visibleStages.add(stage)
        if (!this.isRunning) {
            this.isRunning = true
            this.previousTime = performance.now()
            requestAnimationFrame(this.drawFrame)
        }
    }

    hide(stage: PreviewStage): void {
        this.visibleStages.delete(stage)
    }

    draw(preview: PreviewScene, canvas: HTMLCanvasElement, yaw: number, pitch: number): void {
        const { width, height } = canvas
        const context = canvas.getContext('2d')
        if (width === 0 || height === 0 || !context) {
            return
        }

        const source = this.renderer.domElement
        if (source.width < width || source.height < height) {
            this.renderer.setSize(Math.max(source.width, width), Math.max(source.height, height), false)
        }
        this.renderer.setViewport(0, 0, width, height)
        this.renderer.setScissor(0, 0, width, height)
        this.renderer.setScissorTest(true)

        const { target, distance } = preview.camera
        this.camera.aspect = width / height
        this.camera.position.set(
            target.x + Math.sin(yaw) * Math.cos(pitch) * distance,
            target.y + Math.sin(pitch) * distance,
            target.z + Math.cos(yaw) * Math.cos(pitch) * distance,
        )
        this.camera.lookAt(target)
        this.camera.updateProjectionMatrix()
        this.renderer.render(preview.scene, this.camera)

        context.clearRect(0, 0, width, height)
        context.drawImage(source, 0, source.height - height, width, height, 0, 0, width, height)
    }

    private readonly drawFrame = (time: number): void => {
        const delta = Math.min(Math.max(0, time - this.previousTime) / 1000, MAX_STEP_SECONDS)
        this.previousTime = time
        this.visibleStages.forEach(stage => stage.advance(delta))
        this.isRunning = this.visibleStages.size > 0
        if (this.isRunning) {
            requestAnimationFrame(this.drawFrame)
        }
    }
}

let sharedRenderer: SharedRenderer | null = null

/**
 * Shows 3D previews in a canvas, one at a time. Visitors can drag it to look around.
 */
export class PreviewStage {
    private readonly renderer: SharedRenderer
    private readonly isStill = window.matchMedia('(prefers-reduced-motion: reduce)').matches
    private readonly observers: { disconnect: () => void }[] = []
    private preview: PreviewScene | null = null
    private shownSlot: Cosmetic['slot'] | null = null
    private startYaw = 0
    private elapsed = 0
    private yaw = 0
    private pitch = 0
    private isDragging = false

    /**
     * @throws Error If the browser has no WebGL
     */
    constructor(private readonly canvas: HTMLCanvasElement) {
        this.renderer = sharedRenderer ??= new SharedRenderer()
        this.followPointer()

        const resizeObserver = new ResizeObserver(() => {
            const ratio = Math.min(window.devicePixelRatio, MAX_PIXEL_RATIO)
            canvas.width = Math.round(canvas.clientWidth * ratio)
            canvas.height = Math.round(canvas.clientHeight * ratio)
            this.draw()
        })
        resizeObserver.observe(canvas)
        this.observers.push(resizeObserver)

        if (!this.isStill) {
            const intersectionObserver = new IntersectionObserver(([entry]) => {
                if (entry.isIntersecting) {
                    this.renderer.show(this)
                } else {
                    this.renderer.hide(this)
                }
            })
            intersectionObserver.observe(canvas)
            this.observers.push(intersectionObserver)
        }
    }

    /**
     * @returns false if this page can't draw the cosmetic
     */
    show(cosmetic: Cosmetic): boolean {
        this.clear()
        this.preview = createPreviewScene(cosmetic)
        if (!this.preview) {
            return false
        }

        this.elapsed = 0
        this.shownSlot = cosmetic.slot
        this.startYaw = this.preview.camera.yaw
        this.yaw = this.startYaw
        this.pitch = this.preview.camera.pitch
        if (this.isStill) {
            this.skipTo(this.preview.stillAt)
            whenPlayerSkinLoads(() => this.draw())
        } else {
            this.preview.update(0, 0)
        }
        this.draw()

        return true
    }

    /**
     * Shows a change to the cosmetic, and keeps the camera where the visitor put it. Particles that are in the air stay
     * there if possible.
     *
     * @returns false if this page can't draw the cosmetic
     */
    edit(cosmetic: Cosmetic): boolean {
        const isSameSlot = cosmetic.slot === this.shownSlot
        if (isSameSlot && !this.isStill && this.preview?.change?.(cosmetic.settings)) {
            return true
        }

        const { yaw, pitch, startYaw } = this
        const isShown = this.show(cosmetic)
        // Some effects are only visible from their own side, such as wings
        if (isShown && isSameSlot && startYaw === this.startYaw) {
            this.yaw = yaw
            this.pitch = pitch
            this.draw()
        }

        return isShown
    }

    /** Releases everything. The stage can't be used after this. */
    dispose(): void {
        this.observers.forEach(observer => observer.disconnect())
        this.renderer.hide(this)
        this.clear()
    }

    clear(): void {
        if (this.preview) {
            disposePreviewScene(this.preview)
            this.preview = null
        }
    }

    advance(deltaSeconds: number): void {
        if (!this.preview) {
            return
        }
        this.elapsed += deltaSeconds
        this.preview.update(deltaSeconds, this.elapsed)
        if (!this.isDragging) {
            this.yaw += (this.preview.camera.turnSpeed ?? 0) * deltaSeconds
        }
        this.draw()
    }

    private skipTo(seconds: number): void {
        const step = 1 / 30
        for (let time = 0; time <= seconds; time += step) {
            this.preview?.update(step, time)
        }
    }

    private draw(): void {
        if (this.preview) {
            this.renderer.draw(this.preview, this.canvas, this.yaw, this.pitch)
        }
    }

    private followPointer(): void {
        this.canvas.addEventListener('pointerdown', event => {
            this.isDragging = true
            this.canvas.setPointerCapture(event.pointerId)
        })
        this.canvas.addEventListener('pointermove', event => {
            if (!this.isDragging) {
                return
            }
            this.yaw -= event.movementX * 0.01
            this.pitch = Math.min(MAX_PITCH, Math.max(0, this.pitch + event.movementY * 0.01))
            if (this.isStill) {
                this.draw()
            }
        })
        const stop = () => {
            this.isDragging = false
        }
        this.canvas.addEventListener('pointerup', stop)
        this.canvas.addEventListener('pointercancel', stop)
    }
}
