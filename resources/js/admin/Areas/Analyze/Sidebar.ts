import { Routes } from '@/admin/Navigation/Routes'
import type { SidebarSection } from '@/admin/Navigation/types'

export const sidebarMenu: SidebarSection[] = [
    {
        title: 'Players',
        children: [
            {
                title: 'Retention',
                route: Routes.analyze.playerRetention,
                icon: 'users',
                permission: 'web.analyze.view',
            },
            {
                title: 'New Players',
                route: Routes.analyze.newPlayers,
                icon: 'sparkles',
                permission: 'web.analyze.view',
            },
            {
                title: 'Monetization',
                route: Routes.analyze.monetization,
                icon: 'cash',
                permission: 'web.manage.donations.view',
            },
        ],
    },
    {
        title: 'Minecraft',
        children: [
            {
                title: 'Command Usage',
                route: Routes.analyze.commandUsage,
                icon: 'prompt',
                permission: 'web.analyze.view',
            },
            {
                title: 'Server',
                route: Routes.analyze.server,
                icon: 'servers',
                permission: 'web.analyze.view',
            },
            {
                title: 'Worlds & Warps',
                route: Routes.analyze.worldsAndWarps,
                icon: 'warp',
                permission: 'web.analyze.view',
            },
        ],
    },
]
