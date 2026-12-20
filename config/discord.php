<?php

return [
    /**
     * Channel for architects to review build rank applications
     */
    'webhook_architect_forum_channel' => env('DISCORD_WEBHOOK_ARCHITECT_FORUM'),

    /**
     * ID of the forum channel that the architect forum webhook posts into (the parent of each review thread)
     */
    'architect_forum_channel_id' => env('DISCORD_ARCHITECT_FORUM_CHANNEL_ID'),

    /**
     * Forum channel for staff to review staff applications
     */
    'webhook_staff_application_forum_channel' => env('DISCORD_WEBHOOK_STAFF_APPLICATION_FORUM'),

    /**
     * ID of the forum channel that the staff application webhook posts into (the parent of each review thread)
     */
    'staff_application_forum_channel_id' => env('DISCORD_STAFF_APPLICATION_FORUM_CHANNEL_ID'),

    /**
     * Optional Discord role to mention when a staff application arrives
     */
    'staff_application_review_role_id' => env('DISCORD_STAFF_APPLICATION_REVIEW_ROLE_ID'),

    /**
     * Channel for architect notifications
     */
    'webhook_architect_chat_channel' => env('DISCORD_WEBHOOK_ARCHITECT_CHAT'),

    /**
     * Channel for ban appeal submissions
     */
    'webhook_ban_appeal_channel' => env('DISCORD_WEBHOOK_BAN_APPEAL'),

    /**
     * Channel for standard player report submissions
     */
    'webhook_player_report_staff_channel' => env('DISCORD_WEBHOOK_PLAYER_REPORT_STAFF'),

    /**
     * Channel for administrator-only player report submissions
     */
    'webhook_player_report_admin_channel' => env('DISCORD_WEBHOOK_PLAYER_REPORT_ADMIN'),

    /**
     * Channel for security alert notifications
     */
    'webhook_security_alert_channel' => env('DISCORD_WEBHOOK_SECURITY_ALERT'),

    /**
     * Optional Discord role to mention for security alerts sent to Discord
     */
    'security_alert_staff_role_id' => env('DISCORD_SECURITY_ALERT_STAFF_ROLE_ID'),

    /**
     * Channel for contact form submissions
     */
    'webhook_contact_channel' => env('DISCORD_WEBHOOK_CONTACT'),

    /**
     * Channel for send OP elevation audit logs
     */
    'webhook_op_elevation_channel' => env('DISCORD_WEBHOOK_OP_ELEVATION'),

    /**
     * Invite URL to join our Discord server
     */
    'invite_url' => 'https://discord.gg/3NYaUeScDX',
];
