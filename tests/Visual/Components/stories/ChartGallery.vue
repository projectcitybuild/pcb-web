<script setup lang="ts">
import BarList from '../../../../resources/js/admin/Components/Charts/BarList.vue'
import ProportionBar from '../../../../resources/js/admin/Components/Charts/ProportionBar.vue'
import StatTile from '../../../../resources/js/admin/Components/Charts/StatTile.vue'

const commands = [
    { key: 'home', label: '/home', value: 1200 },
    { key: 'warp', label: '/warp', value: 640 },
    { key: 'a-very-long-command', label: '/a-command-with-a-name-that-is-too-long-for-the-space-that-it-has', value: 80 },
    { key: 'msg', label: '/msg', value: 4 },
]
const gameModes = [
    { key: 'survival', label: 'Survival', value: 7200, barClass: 'bg-chart-context' },
    { key: 'creative', label: 'Creative', value: 3600, barClass: 'bg-accent' },
    { key: 'spectator', label: 'Spectator', value: 0, barClass: 'bg-chart-critical' },
]
const comparisonLabel = 'vs the 7 days before'
</script>

<template>
    <div class="grid gap-6">
        <div class="grid grid-cols-3 gap-4">
            <StatTile label="Players" value="1,204" change="+12%" direction="up" up-is="good" :comparison-label="comparisonLabel" :trend="[4, 6, 5, 9, 8, 12]" />
            <StatTile label="Failed commands" value="38" change="+4%" direction="up" up-is="bad" :comparison-label="comparisonLabel" />
            <StatTile label="Average session" :value="null" :change="null" direction="flat" up-is="neutral" :comparison-label="comparisonLabel" />
        </div>
        <div class="grid grid-cols-2 items-start gap-6">
            <BarList :items="commands" :total="1924" label="Commands" />
            <div class="grid gap-6">
                <ProportionBar :segments="gameModes" label="Play time by game mode" />
                <ProportionBar :segments="[]" label="Play time by world" empty-message="No play time in this range" />
            </div>
        </div>
    </div>
</template>
