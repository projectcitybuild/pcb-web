declare global {
    interface AdminReviewPageProps {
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
        'review/BanAppeals/BanAppealShow': App.Http.Data.AdminBanAppealPageData
        'review/BanAppeals/BanAppealList': {
            banAppeals?: AdminPaginator<App.Http.Data.AdminBanAppealData>
            filters: { status: string }
        }
        'review/PlayerReports/PlayerReportList': App.Http.Data.AdminPlayerReportListPageData
        'review/PlayerReports/PlayerReportShow': App.Http.Data.AdminPlayerReportPageData
        'review/SecurityAlerts/SecurityAlertList': App.Http.Data.AdminSecurityAlertListPageData
        'review/SecurityAlerts/SecurityAlertShow': App.Http.Data.AdminSecurityAlertPageData
        'review/Home': App.Http.Data.AdminReviewHomePageData
    }
}

export {}
