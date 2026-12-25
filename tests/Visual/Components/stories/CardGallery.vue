<script setup lang="ts">
import Card from '../../../../resources/js/admin/Components/Ui/Card.vue'

const variants = ['default', 'outlined', 'elevated', 'muted', 'success', 'danger', 'warning'] as const
</script>

<template>
    <div class="grid grid-cols-2 gap-4">
        <Card v-for="variant in variants" :key="variant" :variant="variant">
            {{ variant }} card
        </Card>
        <Card>
            <template #header>
                Header
            </template>
            Body
            <template #footer>
                Footer
            </template>
        </Card>
    </div>
</template>
