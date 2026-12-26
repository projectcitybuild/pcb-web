<script setup lang="ts">
import Card from '@/admin/Components/Ui/Card.vue'
import TabPanel from '@/admin/Components/Ui/TabPanel.vue'
import PlayerIPListTable from './PlayerIPListTable.vue'
import InfinitePagination from '@/admin/Components/Table/InfinitePagination.vue'
import usePermissions from '@/admin/Composables/usePermissions'

interface Props {
    player: App.Http.Data.Admin.Manage.Players.AdminPlayerData
    activeTab: string
}

const props = defineProps<Props>()
const { can } = usePermissions()
</script>

<template>
    <TabPanel v-if="can('web.manage.players.view_ips')" tab-id="ip-addresses" id-prefix="player" :active-tab="activeTab" class="mt-4">
        <Card padding="none">
            <div class="p-4 sm:px-5">
                <h2 class="text-base font-semibold text-foreground">Known IP addresses</h2>
                <p class="mt-0.5 text-sm text-muted">Network addresses seen for this player.</p>
            </div>
            <!-- @vue-generic {App.Http.Data.Admin.Manage.Players.MinecraftPlayerIpData} -->
            <InfinitePagination
                :path="'/manage/players/' + player.id + '/ips'"
                v-slot="source"
                class="overflow-x-auto"
            >
                <PlayerIPListTable :ips="source.data"/>
            </InfinitePagination>
        </Card>
    </TabPanel>
</template>
