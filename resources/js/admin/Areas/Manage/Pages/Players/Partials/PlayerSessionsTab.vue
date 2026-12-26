<script setup lang="ts">
import Card from '@/admin/Components/Ui/Card.vue'
import TabPanel from '@/admin/Components/Ui/TabPanel.vue'
import PlayerSessionListTable from './PlayerSessionListTable.vue'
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
    <TabPanel v-if="can('web.manage.players.view')" tab-id="sessions" id-prefix="player" :active-tab="activeTab" class="mt-4">
        <Card padding="none">
            <div class="p-4 sm:px-5">
                <h2 class="text-base font-semibold text-foreground">Session history</h2>
                <p class="mt-0.5 text-sm text-muted">Login and logout records for this player.</p>
            </div>
            <!-- @vue-generic {App.Http.Data.Admin.Manage.Players.MinecraftPlayerSessionData} -->
            <InfinitePagination
                :path="'/manage/players/' + player.id + '/sessions'"
                v-slot="source"
                class="overflow-x-auto"
            >
                <PlayerSessionListTable :sessions="source.data" />
            </InfinitePagination>
        </Card>
    </TabPanel>
</template>
