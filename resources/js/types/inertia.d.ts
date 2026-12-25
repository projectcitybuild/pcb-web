import '@inertiajs/core'

declare module '@inertiajs/core' {
    interface InertiaConfig {
        sharedPageProps: AdminSharedPageProps
    }
}

declare global {
    type JsonValue = null | boolean | number | string | JsonValue[] | { [key: string]: JsonValue }

    type AdminSharedPageProps = Pick<App.Http.Data.AdminSharedPagePropsData, 'is_admin' | 'permissions'>
        & Partial<Omit<App.Http.Data.AdminSharedPagePropsData, 'is_admin' | 'permissions'>>

    /** A page of rows, as Laravel's LengthAwarePaginator sends it. */
    type AdminPaginator<Row> = {
        data: Row[]
        current_page: number
        last_page: number
        total: number
        from: number | null
        to: number | null
        path: string
        next_page_url: string | null
        links: Array<{ url: string | null; label: string; active: boolean }>
    }

    type AdminListSort = {
        sort: string | null
        direction: 'asc' | 'desc' | null
    }

    /**
     * Pages with data of their own use a generated page data class. Lists that RendersAdminLists renders load their
     * rows later, so they combine the generated row type with the shared list types here.
     */
    interface AdminInertiaPageProps {
        'audit/BackgroundJobs/Overview': App.Http.Data.AdminBackgroundJobOverviewPageData
        'audit/BackgroundJobs/RunList': App.Http.Data.AdminBackgroundJobRunListPageData
        'audit/BackgroundJobs/ScheduledTasks': App.Http.Data.AdminScheduledTaskListPageData
        'audit/BackgroundJobs/Jobs': App.Http.Data.AdminBackgroundJobStatisticsPageData
        'audit/BackgroundJobs/Show': App.Http.Data.AdminBackgroundJobRunPageData
        'audit/CommandExecutions/CommandExecutionList': App.Http.Data.AdminCommandExecutionListPageData
        'analyze/CommandUsage/CommandUsageDashboard': AdminListSort & {
            filters: App.Http.Data.AdminCommandUsageFiltersData
            dashboard: App.Http.Data.AdminCommandUsageDashboardData
            commandOptions: string[]
            commands: AdminPaginator<App.Http.Data.AdminCommandUsageRowData>
        }
        'analyze/Server/ServerDashboard': App.Http.Data.AdminServerAnalyticsPageData
        'manage/Accounts/AccountShow': App.Http.Data.AdminAccountPageData
        'manage/Accounts/AccountDeletionArchive': App.Http.Data.AdminAccountDeletionArchivePageData
        'manage/Accounts/AccountList': AdminListSort & {
            accounts?: AdminPaginator<App.Http.Data.AdminAccountData>
        }
        'manage/Accounts/AccountEdit': App.Http.Data.AdminAccountPageData
        'manage/Accounts/AccountCreate': {}
        'manage/Accounts/AccountPlayerSelect': App.Http.Data.AdminAccountPlayerSelectPageData
        'manage/Accounts/AccountRoleSelect': App.Http.Data.AdminAccountRoleSelectPageData
        'manage/Accounts/AccountBadgeSelect': App.Http.Data.AdminAccountBadgeSelectPageData
        'manage/Badges/BadgeList': AdminListSort & {
            badges?: AdminPaginator<App.Http.Data.AdminAccountBadgeData>
        }
        'manage/Badges/BadgeCreate': {}
        'manage/Badges/BadgeEdit': App.Http.Data.AdminBadgeEditPageData
        'manage/Badges/BadgeAccountList': AdminListSort & {
            accounts?: AdminPaginator<App.Http.Data.AdminAccountData>
            badge: App.Http.Data.AdminAccountBadgeData
        }
        'manage/Trophies/TrophyList': AdminListSort & {
            trophies?: AdminPaginator<App.Http.Data.AdminTrophyData>
            event: App.Http.Data.AdminEventOptionData | null
        }
        'manage/Trophies/TrophyCreate': App.Http.Data.AdminTrophyCreatePageData
        'manage/Trophies/TrophyEdit': App.Http.Data.AdminTrophyEditPageData
        'manage/Milestones/MilestoneList': AdminListSort & {
            milestones?: AdminPaginator<App.Http.Data.AdminMilestoneData>
        }
        'manage/Milestones/MilestoneCreate': App.Http.Data.AdminMilestoneCreatePageData
        'manage/Milestones/MilestoneEdit': App.Http.Data.AdminMilestoneEditPageData
        'manage/Events/EventList': AdminListSort & {
            events?: AdminPaginator<App.Http.Data.AdminEventData>
        }
        'manage/Events/EventCreate': {}
        'manage/Events/EventEdit': App.Http.Data.AdminEventEditPageData
        'manage/Homes/HomeList': AdminListSort & {
            homes?: AdminPaginator<App.Http.Data.MinecraftHomeData>
        }
        'manage/Homes/HomeCreate': App.Http.Data.AdminHomeCreatePageData
        'manage/Homes/HomeEdit': App.Http.Data.AdminHomeEditPageData
        'manage/Warps/WarpList': AdminListSort & {
            warps?: AdminPaginator<App.Http.Data.MinecraftWarpData>
        }
        'manage/Warps/WarpCreate': App.Http.Data.AdminWarpCreatePageData
        'manage/Warps/WarpEdit': App.Http.Data.AdminWarpEditPageData
        'manage/Worlds/WorldList': AdminListSort & {
            worlds?: AdminPaginator<App.Http.Data.MinecraftWorldData>
        }
        'manage/Worlds/WorldCreate': {}
        'manage/Worlds/WorldEdit': App.Http.Data.AdminWorldEditPageData
        'manage/Servers/ServerList': App.Http.Data.AdminServerListPageData
        'manage/Servers/ServerCreate': {}
        'manage/Servers/ServerEdit': App.Http.Data.AdminServerEditPageData
        'manage/ServerTokens/ServerTokenList': App.Http.Data.AdminServerTokenListPageData
        'manage/ServerTokens/ServerTokenCreate': App.Http.Data.AdminServerTokenCreatePageData
        'manage/ServerTokens/ServerTokenEdit': App.Http.Data.AdminServerTokenEditPageData
        'manage/PlayerBans/PlayerBanList': AdminListSort & {
            bans?: AdminPaginator<App.Http.Data.AdminGamePlayerBanData>
        }
        'manage/PlayerBans/PlayerBanCreate': {}
        'manage/PlayerBans/PlayerBanEdit': App.Http.Data.AdminPlayerBanEditPageData
        'manage/IPBans/IPBanList': AdminListSort & {
            bans?: AdminPaginator<App.Http.Data.AdminGameIPBanData>
        }
        'manage/IPBans/IPBanCreate': {}
        'manage/IPBans/IPBanEdit': App.Http.Data.AdminIPBanEditPageData
        'manage/Warnings/WarningList': AdminListSort & {
            warnings?: AdminPaginator<App.Http.Data.AdminPlayerWarningData>
        }
        'manage/Warnings/WarningCreate': {}
        'manage/Warnings/WarningEdit': App.Http.Data.AdminWarningEditPageData
        'manage/Roles/RoleList': AdminListSort & {
            roles?: App.Http.Data.AdminRoleData[]
        }
        'manage/Roles/RoleCreate': {}
        'manage/Roles/RoleEdit': App.Http.Data.AdminRoleEditPageData
        'manage/Roles/RolePermissionSelect': App.Http.Data.AdminRolePermissionSelectPageData
        'manage/Roles/RoleAccountList': AdminListSort & {
            accounts?: AdminPaginator<App.Http.Data.AdminAccountData>
            role: App.Http.Data.AdminRoleData
        }
        'manage/Donations/DonationList': AdminListSort & {
            donations?: AdminPaginator<App.Http.Data.AdminDonationData>
        }
        'manage/Donations/DonationCreate': {}
        'manage/Donations/DonationShow': App.Http.Data.AdminDonationPageData
        'manage/Donations/DonationEdit': App.Http.Data.AdminDonationPageData
        'manage/DonationPerks/DonationPerkList': AdminListSort & {
            perks?: AdminPaginator<App.Http.Data.AdminDonationPerkData>
        }
        'manage/DonationPerks/DonationPerkCreate': App.Http.Data.AdminDonationPerkCreatePageData
        'manage/DonationPerks/DonationPerkEdit': App.Http.Data.AdminDonationPerkEditPageData
        'manage/Perks/PerkList': AdminListSort & {
            perks?: AdminPaginator<App.Http.Data.AdminPerkData>
        }
        'manage/Perks/PerkCreate': App.Http.Data.AdminPerkCreatePageData
        'manage/Perks/PerkEdit': App.Http.Data.AdminPerkEditPageData
        'manage/Products/ProductList': AdminListSort & {
            products?: AdminPaginator<App.Http.Data.AdminProductData>
        }
        'manage/Products/ProductCreate': App.Http.Data.AdminProductCreatePageData
        'manage/Products/ProductEdit': App.Http.Data.AdminProductEditPageData
        'manage/Purchases/PurchaseList': AdminListSort & {
            purchases?: AdminPaginator<App.Http.Data.AdminPurchaseData>
        }
        'manage/Permissions/PermissionList': App.Http.Data.AdminPermissionListPageData
        'manage/Players/PlayerList': AdminListSort & {
            players?: AdminPaginator<App.Http.Data.MinecraftPlayerData>
        }
        'manage/Players/PlayerCreate': {}
        'manage/Players/PlayerEdit': App.Http.Data.AdminPlayerPageData
        'manage/Players/PlayerShow': App.Http.Data.AdminPlayerPageData
        'review/BuilderRankApplications/BuilderRankApplicationList': {
            applications?: AdminPaginator<App.Http.Data.AdminBuilderRankApplicationData>
            filters: { status: string }
        }
        'review/BuilderRankApplications/BuilderRankApplicationShow': App.Http.Data.AdminBuilderRankApplicationPageData
        'review/StaffApplications/StaffApplicationList': {
            applications?: AdminPaginator<App.Http.Data.AdminStaffApplicationData>
            filters: { status: string }
        }
        'review/StaffApplications/StaffApplicationShow': App.Http.Data.AdminStaffApplicationPageData
        'audit/OpElevations/OpElevationList': App.Http.Data.AdminOpElevationListPageData
        'audit/OpElevations/OpElevationShow': App.Http.Data.AdminOpElevationPageData
        'audit/Activity/AuditList': App.Http.Data.AdminAuditListPageData
        'audit/Activity/AuditShow': App.Http.Data.AdminAuditPageData
        'review/BanAppeals/BanAppealShow': App.Http.Data.AdminBanAppealPageData
        'review/BanAppeals/BanAppealList': {
            banAppeals?: AdminPaginator<App.Http.Data.AdminBanAppealData>
            filters: { status: string }
        }
        'review/PlayerReports/PlayerReportList': App.Http.Data.AdminPlayerReportListPageData
        'review/PlayerReports/PlayerReportShow': App.Http.Data.AdminPlayerReportPageData
        'review/SecurityAlerts/SecurityAlertList': App.Http.Data.AdminSecurityAlertListPageData
        'review/SecurityAlerts/SecurityAlertShow': App.Http.Data.AdminSecurityAlertPageData
        'audit/ItemContentAudits/ItemContentAuditList': App.Http.Data.AdminItemContentAuditListPageData
        'manage/Discord/DiscordRoleMappingList': App.Http.Data.AdminDiscordRoleMappingListPageData
        'manage/PassportClients/PassportClientList': App.Http.Data.AdminPassportClientListPageData
        'manage/PassportClients/PassportClientEdit': App.Http.Data.AdminPassportClientEditPageData
        'manage/Home': App.Http.Data.AdminManageHomePageData
        'review/Home': App.Http.Data.AdminReviewHomePageData
        'manage/MinecraftConfig/MinecraftConfig': App.Http.Data.AdminMinecraftConfigPageData
        'manage/PlayerMail/PlayerMailList': App.Http.Data.AdminPlayerMailListPageData
        'manage/PlayerMail/PlayerMailCreate': App.Http.Data.PlayerMailComposePageData
        'manage/PlayerMail/PlayerMailShow': App.Http.Data.AdminPlayerMailPageData
    }

    type AdminPageProps<Component extends keyof AdminInertiaPageProps> =
        AdminSharedPageProps & AdminInertiaPageProps[Component]
}

export {}
