<script setup lang="ts">
import FunnelChart from '../../../../resources/js/admin/Components/Charts/FunnelChart.vue'

const steps = [
    { key: 'joined', label: 'Joined', description: 'Played for the first time', value: 1480 },
    { key: 'returned', label: 'Came back', description: 'Played again on a later day', value: 810 },
    { key: 'linked', label: 'Linked an account', description: 'Has a website account linked now', note: '6 more did this without every step above.', value: 810 },
    { key: 'voted', label: 'Voted', value: 3 },
    { key: 'paid', label: 'Paid', value: 0 },
]
</script>

<template>
    <FunnelChart label="New players" :steps="steps" />
</template>
