<script setup lang="ts">
import { ref } from 'vue'
import TabPanel from '../../../../resources/js/admin/Components/Ui/TabPanel.vue'
import Tabs from '../../../../resources/js/admin/Components/Ui/Tabs.vue'

const tabs = [
    { id: 'details', label: 'Details' },
    { id: 'linked-players', label: 'Linked players' },
    { id: 'bans', label: 'Bans' },
]
const activeTab = ref('details')
</script>

<template>
    <div class="grid gap-4">
        <Tabs v-model="activeTab" :tabs="tabs" id-prefix="account" ariaLabel="Account sections" />
        <TabPanel v-for="tab in tabs" :key="tab.id" :tab-id="tab.id" :active-tab="activeTab" id-prefix="account">
            {{ tab.label }} panel
        </TabPanel>
    </div>
</template>
