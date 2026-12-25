<script setup lang="ts">
import { ref } from 'vue'
import DateTimeInput from '../../../../resources/js/admin/Components/Forms/DateTimeInput.vue'

const value = ref<Date | null>(new Date('2026-01-20T18:30:00Z'))
</script>

<template>
    <div class="min-h-[26rem] w-80">
        <DateTimeInput id="expires_at" v-model="value" label="Expiry" description="In your own timezone." error="Choose a later date." />
    </div>
</template>
