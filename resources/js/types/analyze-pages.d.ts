declare global {
    interface AdminAnalyzePageProps {
        'analyze/CommandUsage/CommandUsageDashboard': AdminListSort & {
            filters: App.Http.Data.Admin.Analyze.AdminCommandUsageFiltersData
            dashboard: App.Http.Data.Admin.Analyze.AdminCommandUsageDashboardData
            commandOptions: string[]
            commands: AdminPaginator<App.Http.Data.Admin.Analyze.AdminCommandUsageRowData>
        }
        'analyze/Monetization/MonetizationDashboard': App.Http.Data.Admin.Analyze.AdminMonetizationPageData
        'analyze/NewPlayers/NewPlayerFunnel': App.Http.Data.Admin.Analyze.AdminNewPlayerFunnelPageData
        'analyze/PlayerRetention/PlayerRetentionDashboard': App.Http.Data.Admin.Analyze.AdminPlayerRetentionPageData
        'analyze/Server/ServerDashboard': App.Http.Data.Admin.Analyze.AdminServerAnalyticsPageData
        'analyze/WorldsAndWarps/WorldsAndWarpsDashboard': App.Http.Data.Admin.Analyze.AdminPlacePopularityPageData
    }
}

export {}
