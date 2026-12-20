import { Routes } from '../../Navigation/Routes'
import type { SidebarSection } from '../../Navigation/Sidebar'

export const sidebarMenu: SidebarSection[] = [
    {
        'title': 'Logs',
        children: [
            {
                title: 'System Logs',
                route: '/audit',
                icon: 'auditLogs',
            },
            {
                title: 'Command Usage',
                route: Routes.audit.commandExecutions,
                icon: 'prompt',
            },
            {
                title: 'OP Elevations',
                route: '/audit/op-elevations',
                icon: 'hourglass',
            },
            {
                title: 'Item Content',
                route: Routes.audit.itemContentAudits.list,
                icon: 'sword',
            },
        ]
    },
    {
        'title': 'Background Jobs',
        children: [
            {
                title: 'Overview',
                route: Routes.audit.backgroundJobs.overview,
                icon: 'dashboard',
            },
            {
                title: 'Runs',
                route: Routes.audit.backgroundJobs.runs,
                icon: 'clockSearch',
            },
            {
                title: 'Scheduled Tasks',
                route: Routes.audit.backgroundJobs.scheduledTasks,
                icon: 'clock',
            },
        ]
    },
]
