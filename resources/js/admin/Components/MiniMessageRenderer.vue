<script setup lang="ts">
import type { MiniMessage as MiniMessageApi } from 'minimessage-js'
import miniMessageModuleUrl from 'minimessage-js/dist/minimessage.esm.js?url'
import { onMounted, ref, watch } from 'vue'
import { loadMailMiniMessage } from '../../lib/mail-minimessage'

interface Props {
    text: string,
    placeholder: string,
    tag?: 'span' | 'div',
    /**
     * Only allows the tags that player mail supports, so the preview matches
     * how players see the mail on the website and in-game.
     */
    mailTags?: boolean,
}

const props = withDefaults(defineProps<Props>(), {
    tag: 'div',
    mailTags: false,
})

const preview = ref<HTMLElement>()
let miniMessage: MiniMessageApi | undefined

function renderPreview(): void {
    if (!preview.value) {
        return
    }

    preview.value.replaceChildren()

    if (!miniMessage) {
        preview.value.textContent = props.text || props.placeholder
        return
    }

    try {
        miniMessage.toHTML(miniMessage.deserialize(props.text || props.placeholder), preview.value)
    } catch {
        preview.value.textContent = props.text || props.placeholder
    }
}

onMounted(async () => {
    try {
        if (props.mailTags) {
            miniMessage = await loadMailMiniMessage()
        } else {
            const { MiniMessage } = await import(/* @vite-ignore */ miniMessageModuleUrl)
            miniMessage = MiniMessage.miniMessage()
        }
    } catch {
        miniMessage = undefined
    }

    renderPreview()
})

watch(() => props.text, renderPreview)
</script>

<template>
    <component :is="tag" ref="preview" />
</template>