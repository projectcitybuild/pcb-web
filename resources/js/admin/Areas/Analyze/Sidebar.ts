import { Routes } from '@/admin/Navigation/Routes'
import type { SidebarSection } from '@/admin/Navigation/Sidebar'

export const sidebarMenu: SidebarSection[] = [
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
        ],
    },
]
