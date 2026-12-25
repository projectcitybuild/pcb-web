declare global {
    interface AdminAuditPageProps {
        'audit/BackgroundJobs/Overview': App.Http.Data.Admin.Auditing.BackgroundJobs.AdminBackgroundJobOverviewPageData
        'audit/BackgroundJobs/RunList': App.Http.Data.Admin.Auditing.BackgroundJobs.AdminBackgroundJobRunListPageData
        'audit/BackgroundJobs/ScheduledTasks': App.Http.Data.Admin.Auditing.BackgroundJobs.AdminScheduledTaskListPageData
        'audit/BackgroundJobs/Jobs': App.Http.Data.Admin.Auditing.BackgroundJobs.AdminBackgroundJobStatisticsPageData
        'audit/BackgroundJobs/Show': App.Http.Data.Admin.Auditing.BackgroundJobs.AdminBackgroundJobRunPageData
        'audit/CommandExecutions/CommandExecutionList': App.Http.Data.Admin.Auditing.CommandExecutions.AdminCommandExecutionListPageData
        'audit/OpElevations/OpElevationList': App.Http.Data.Admin.Auditing.OpElevations.AdminOpElevationListPageData
        'audit/OpElevations/OpElevationShow': App.Http.Data.Admin.Auditing.OpElevations.AdminOpElevationPageData
        'audit/Activity/AuditList': App.Http.Data.Admin.Auditing.Activity.AdminAuditListPageData
        'audit/Activity/AuditShow': App.Http.Data.Admin.Auditing.Activity.AdminAuditPageData
        'audit/ItemContentAudits/ItemContentAuditList': App.Http.Data.Admin.Auditing.ItemContentAudits.AdminItemContentAuditListPageData
    }
}

export {}
