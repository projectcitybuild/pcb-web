declare global {
    interface AdminAnalyzePageProps {
        'analyze/CommandUsage/CommandUsageDashboard': AdminListSort & {
            filters: App.Http.Data.AdminCommandUsageFiltersData
            dashboard: App.Http.Data.AdminCommandUsageDashboardData
            commandOptions: string[]
            commands: AdminPaginator<App.Http.Data.AdminCommandUsageRowData>
        }
        'analyze/Server/ServerDashboard': App.Http.Data.AdminServerAnalyticsPageData
    }
}

export {}
