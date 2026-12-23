import { Routes } from '../../Navigation/Routes'
import type { SidebarSection } from '../../Navigation/Sidebar'

export const sidebarMenu: SidebarSection[] = [
    {
        title: 'Minecraft',
        children: [
            {
                title: 'Command Usage',
                route: Routes.analyze.commandUsage,
                icon: 'prompt',
            },
            {
                title: 'Server',
                route: Routes.analyze.server,
                icon: 'servers',
            },
        ],
    },
]
