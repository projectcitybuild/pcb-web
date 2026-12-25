import type { Icons } from '../Components/Ui/SvgIcon.vue'

export interface SidebarChild {
    title: string
    route: string
    icon: keyof typeof Icons
    permission?: App.Domains.Permissions.WebAnalyzePermission | App.Domains.Permissions.WebManagePermission | App.Domains.Permissions.WebReviewPermission
    countKey?: 'pending_appeals' | 'pending_build_rank_apps' | 'pending_player_reports' | 'pending_security_alerts' | 'pending_staff_apps'
    badge?: number | string
}

export interface SidebarSection {
    title: string
    children: SidebarChild[]
}
