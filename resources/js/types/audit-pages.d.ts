declare global {
    interface AdminAuditPageProps {
        'audit/BackgroundJobs/Overview': App.Http.Data.AdminBackgroundJobOverviewPageData
        'audit/BackgroundJobs/RunList': App.Http.Data.AdminBackgroundJobRunListPageData
        'audit/BackgroundJobs/ScheduledTasks': App.Http.Data.AdminScheduledTaskListPageData
        'audit/BackgroundJobs/Jobs': App.Http.Data.AdminBackgroundJobStatisticsPageData
        'audit/BackgroundJobs/Show': App.Http.Data.AdminBackgroundJobRunPageData
        'audit/CommandExecutions/CommandExecutionList': App.Http.Data.AdminCommandExecutionListPageData
        'audit/OpElevations/OpElevationList': App.Http.Data.AdminOpElevationListPageData
        'audit/OpElevations/OpElevationShow': App.Http.Data.AdminOpElevationPageData
        'audit/Activity/AuditList': App.Http.Data.AdminAuditListPageData
        'audit/Activity/AuditShow': App.Http.Data.AdminAuditPageData
        'audit/ItemContentAudits/ItemContentAuditList': App.Http.Data.AdminItemContentAuditListPageData
    }
}

export {}
