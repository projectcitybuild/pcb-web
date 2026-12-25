<script setup lang="ts">
import Badge from '../../../../resources/js/admin/Components/Ui/Badge.vue'

const variants = ['default', 'primary', 'success', 'warning', 'danger', 'info'] as const
const tones = ['subtle', 'solid'] as const
const sizes = ['sm', 'md'] as const
</script>

<template>
    <div class="flex flex-col gap-3">
        <template v-for="tone in tones" :key="tone">
            <div v-for="size in sizes" :key="`${tone}-${size}`" class="flex flex-wrap items-center gap-2">
                <Badge v-for="variant in variants" :key="variant" :variant="variant" :tone="tone" :size="size">
                    {{ variant }}
                </Badge>
                <Badge variant="success" :tone="tone" :size="size" dot>
                    Open
                </Badge>
            </div>
        </template>
    </div>
</template>
