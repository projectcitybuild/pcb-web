<script setup lang="ts">
import { ref } from 'vue'
import MiniMessageInput from '../../../../resources/js/admin/Components/Forms/MiniMessageInput.vue'
import MiniMessageRenderer from '../../../../resources/js/admin/Components/Minecraft/MiniMessageRenderer.vue'

const text = ref('<gradient:#5e4fa2:#f79459>Welcome</gradient> <red><bold>new</bold></red> <click:run_command:/spawn>players</click>')
</script>

<template>
    <div class="grid gap-4">
        <MiniMessageInput id="message" v-model="text" label="Message" description="Supports MiniMessage tags." />
        <MiniMessageRenderer :text="text" placeholder="Preview" mail-tags />
    </div>
</template>
