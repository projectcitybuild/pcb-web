declare global {
    interface AdminReviewPageProps {
        'review/BuilderRankApplications/BuilderRankApplicationList': {
            applications?: AdminPaginator<App.Http.Data.Admin.Review.BuilderRanks.AdminBuilderRankApplicationData>
            filters: { status: string }
        }
        'review/BuilderRankApplications/BuilderRankApplicationShow': App.Http.Data.Admin.Review.BuilderRanks.AdminBuilderRankApplicationPageData
        'review/StaffApplications/StaffApplicationList': {
            applications?: AdminPaginator<App.Http.Data.Admin.Review.StaffApplications.AdminStaffApplicationData>
            filters: { status: string }
        }
        'review/StaffApplications/StaffApplicationShow': App.Http.Data.Admin.Review.StaffApplications.AdminStaffApplicationPageData
        'review/BanAppeals/BanAppealShow': App.Http.Data.Admin.Review.BanAppeals.AdminBanAppealPageData
        'review/BanAppeals/BanAppealList': {
            banAppeals?: AdminPaginator<App.Http.Data.Admin.Review.BanAppeals.AdminBanAppealData>
            filters: { status: string }
        }
        'review/PlayerReports/PlayerReportList': App.Http.Data.Admin.Review.PlayerReports.AdminPlayerReportListPageData
        'review/PlayerReports/PlayerReportShow': App.Http.Data.Admin.Review.PlayerReports.AdminPlayerReportPageData
        'review/SecurityAlerts/SecurityAlertList': App.Http.Data.Admin.Review.SecurityAlerts.AdminSecurityAlertListPageData
        'review/SecurityAlerts/SecurityAlertShow': App.Http.Data.Admin.Review.SecurityAlerts.AdminSecurityAlertPageData
        'review/Home': App.Http.Data.Admin.Review.AdminReviewHomePageData
    }
}

export {}
