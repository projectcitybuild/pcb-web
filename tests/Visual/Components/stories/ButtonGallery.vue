<script setup lang="ts">
import Button from '../../../../resources/js/admin/Components/Ui/Button.vue'
import type { ButtonVariant } from '../../../../resources/js/admin/Components/Ui/buttonStyles'

const variants: ButtonVariant[] = ['primary', 'secondary', 'outline', 'ghost', 'danger', 'link']
const sizes = ['sm', 'md', 'lg'] as const
</script>

<template>
    <div class="flex flex-col gap-3">
        <div v-for="size in sizes" :key="size" class="flex flex-wrap items-center gap-2">
            <Button v-for="variant in variants" :key="variant" :variant="variant" :size="size">
                {{ variant }}
            </Button>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <Button disabled>
                Disabled
            </Button>
            <Button loading>
                Loading
            </Button>
            <Button variant="outline" icon-only aria-label="Add">
                +
            </Button>
        </div>
    </div>
</template>
