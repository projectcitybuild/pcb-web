<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import { Link } from '@inertiajs/vue3'
import MinecraftAvatar from '@/admin/Components/Minecraft/MinecraftAvatar.vue'
import FilledButton from '@/admin/Components/Ui/FilledButton.vue'
import DataTable from '@/admin/Components/Table/DataTable.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'

interface Props {
    players: App.Http.Data.Admin.Manage.Players.AdminPlayerSummaryData[],
}
defineProps<Props>()

defineEmits(['unlinkTap'])

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'skin', label: 'Skin' },
    { key: 'uuid', label: 'UUID' },
    { key: 'alias', label: 'Alias' },
]
</script>

<template>
    <DataTable :fields="fields" :rows="players" empty-message="No players linked to this account" :empty-icon="Icons.users">
        <template #skin="{ item }">
            <MinecraftAvatar :uuid="item.uuid" :size="64" />
        </template>
        <template #uuid="{ item }">
            <Link
                prefetch
                :href="Routes.manage.players.show(item.id)"
                class="text-primary font-semibold underline"
            >
                {{ item.uuid }}
            </Link>
        </template>
        <template #actions="{ item }">
            <FilledButton variant="danger" size="sm" @click="$emit('unlinkTap', item.id)">
                Unlink
            </FilledButton>
        </template>
    </DataTable>
</template>
