<script setup lang="ts">
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import Badge from '@/admin/Components/Ui/Badge.vue'
import { isAdminPathActive } from '@/admin/Navigation/useAdminNavigation'

const props = defineProps<{
    href: string
    label: string
    badge?: number | string
}>()

const page = usePage()
const active = computed(() => isAdminPathActive(page.url, props.href))
</script>

<template>
    <Link
        prefetch
        :href="href"
        :aria-current="active ? 'page' : undefined"
        :class="[
            'flex min-h-9 items-center gap-3 rounded-lg px-2 text-sm transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus',
            active ? 'font-semibold text-foreground' : 'text-muted hover:bg-surface-muted/60 hover:text-foreground',
        ]"
    >
        <span v-if="$slots.icon" class="flex size-5 shrink-0 items-center justify-center" aria-hidden="true">
            <slot name="icon" />
        </span>

        <span class="min-w-0 flex-1 truncate">{{ label }}</span>

        <Badge v-if="badge && badge !== 0" class="shrink-0" variant="danger" tone="solid" size="sm">
            {{ badge }}
        </Badge>
    </Link>
</template>
