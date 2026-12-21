/** Shared page props for a signed-in administrator with nothing awaiting review. */
export const adminSharedProps: AdminSharedPageProps = {
    signed_in_account: {
        name: 'Visual Test Admin',
        avatarUuid: null,
    },
    success: null,
    pending_appeals: 0,
    pending_build_rank_apps: 0,
    pending_player_reports: 0,
    pending_security_alerts: 0,
    pending_staff_apps: 0,
    is_admin: true,
    permissions: [],
}
