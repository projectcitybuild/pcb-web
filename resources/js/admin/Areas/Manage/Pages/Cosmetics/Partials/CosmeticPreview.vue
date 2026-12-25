<script setup lang="ts">
import { usePage } from '@inertiajs/vue3'
import { onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from 'vue'
import FormPreview from '@/admin/Components/Forms/FormPreview.vue'
import OutlinedButton from '@/admin/Components/Ui/OutlinedButton.vue'
import type { Cosmetic } from '@/lib/cosmetics/cosmetic'
import { usePlayerSkin } from '@/lib/cosmetics/player-skin'
import { PreviewStage } from '@/lib/cosmetics/stage'
import { createTextPreview } from '@/lib/cosmetics/text-preview'

interface Props {
    /** Null while the settings aren't complete. The preview then keeps what it showed. */
    cosmetic: Cosmetic | null,
}

const props = defineProps<Props>()

const canvas = useTemplateRef('canvas')
const text = useTemplateRef('text')
const shown = ref<'scene' | 'text' | 'nothing'>('nothing')
const problem = ref<string | null>(null)
const playerUuid = usePage().props.signed_in_account?.avatarUuid
let stage: PreviewStage | null = null
let pendingFrame = 0

function drawScene(cosmetic: Cosmetic, isRestart: boolean): void {
    // A browser without WebGL can still show the text previews
    try {
        stage ??= new PreviewStage(canvas.value!)
        const isDrawn = isRestart ? stage.show(cosmetic) : stage.edit(cosmetic)
        shown.value = isDrawn ? 'scene' : 'nothing'
        problem.value = isDrawn ? null : 'There is no 3D drawing of this one yet. It still works in-game if Minecraft has it.'
    } catch (error) {
        console.error('Unable to show the 3D preview of a cosmetic.', error)
        shown.value = 'nothing'
        problem.value = 'This browser cannot show 3D previews.'
    }
}

function draw(isRestart = false): void {
    const { cosmetic } = props
    if (!cosmetic) {
        return
    }

    const textPreview = createTextPreview(cosmetic)
    if (textPreview) {
        stage?.clear()
        text.value!.replaceChildren(textPreview)
        shown.value = 'text'
        problem.value = null
    } else {
        drawScene(cosmetic, isRestart)
    }
}

// A slider can change many times before the browser draws once
watch(() => props.cosmetic, () => {
    cancelAnimationFrame(pendingFrame)
    pendingFrame = requestAnimationFrame(() => draw())
})

onMounted(() => {
    usePlayerSkin(playerUuid)
    draw()
})
onBeforeUnmount(() => {
    cancelAnimationFrame(pendingFrame)
    stage?.dispose()
})
</script>

<template>
    <FormPreview title="Preview" live>
        <div class="relative aspect-[4/3] overflow-hidden rounded-lg bg-gradient-to-b from-[#6FA2F7] to-[#BBD5FC]">
            <canvas
                v-show="shown === 'scene'"
                ref="canvas"
                role="img"
                aria-label="3D preview of the cosmetic"
                class="block size-full cursor-grab touch-pan-y active:cursor-grabbing"
            />
            <div v-show="shown === 'text'" ref="text" class="size-full [&>canvas]:size-full" />
            <p v-if="problem" class="absolute inset-0 grid place-items-center p-6 text-center text-sm font-medium text-slate-900">
                {{ problem }}
            </p>
        </div>
        <p class="text-sm text-muted" aria-live="polite">
            <template v-if="!props.cosmetic">Fix the highlighted or empty settings to update the preview.</template>
            <template v-else-if="shown === 'scene'">Drag to look around.</template>
        </p>
        <div v-if="shown === 'scene'">
            <OutlinedButton type="button" variant="secondary" size="sm" :disabled="!props.cosmetic" @click="draw(true)">
                Restart preview
            </OutlinedButton>
        </div>
    </FormPreview>
</template>
