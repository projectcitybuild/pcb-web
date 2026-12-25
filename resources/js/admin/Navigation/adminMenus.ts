import { sidebarMenu as analyzeMenu } from '../Areas/Analyze/Sidebar'
import { sidebarMenu as auditMenu } from '../Areas/Audit/Sidebar'
import { sidebarMenu as manageMenu } from '../Areas/Manage/Sidebar'
import { sidebarMenu as reviewMenu } from '../Areas/Review/Sidebar'
import type { AreaId } from './areaPages'
import type { SidebarSection } from './types'

/**
 * The sidebar menu of each area, before permissions are applied.
 */
export const adminMenus: Record<AreaId, SidebarSection[]> = {
    manage: manageMenu,
    review: reviewMenu,
    audit: auditMenu,
    analyze: analyzeMenu,
}
