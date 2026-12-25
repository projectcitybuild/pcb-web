<script setup lang="ts">
import { ref } from 'vue'
import PlayerPicker from '../../../../resources/js/admin/Components/Minecraft/PlayerPicker.vue'

const uuid = ref<string | null>(null)
const alias = ref<string | null>(null)
</script>

<template>
    <PlayerPicker v-model:uuid="uuid" v-model:alias="alias" />
</template>
