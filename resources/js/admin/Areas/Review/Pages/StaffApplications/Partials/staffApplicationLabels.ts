type StaffApplicationStatus = App.Domains.StaffApplications.Data.StaffApplicationStatus
type StaffTeam = App.Domains.StaffApplications.Data.StaffTeam

export const staffApplicationStatuses: Record<StaffApplicationStatus, {
    label: string,
    queueLabel: string,
    variant: 'warning' | 'success' | 'danger',
}> = {
    pending: { label: 'Pending', queueLabel: 'Awaiting review', variant: 'warning' },
    approved: { label: 'Approved', queueLabel: 'Approved', variant: 'success' },
    denied: { label: 'Denied', queueLabel: 'Denied', variant: 'danger' },
}

export const staffTeamLabels: Record<StaffTeam, string> = {
    technical: 'Technical',
    events: 'Events',
    marketing: 'Marketing',
}
