<?php

namespace App\Http\Routes;

enum RoutesWebAdmin: string
{
    case MANAGE_ACCOUNTS_ACTIVATE_DESTROY = 'manage.accounts.activate.destroy';
    case MANAGE_ACCOUNTS_ACTIVATE_SEND = 'manage.accounts.activate.send';
    case MANAGE_ACCOUNTS_ACTIVATE_UPDATE = 'manage.accounts.activate.update';
    case MANAGE_ACCOUNTS_BADGES_INDEX = 'manage.accounts.badges.index';
    case MANAGE_ACCOUNTS_BADGES_UPDATE = 'manage.accounts.badges.update';
    case MANAGE_ACCOUNTS_BAN_APPEALS_INDEX = 'manage.accounts.ban-appeals.index';
    case MANAGE_ACCOUNTS_BUILDER_RANKS_INDEX = 'manage.accounts.builder-ranks.index';
    case MANAGE_ACCOUNTS_CREATE = 'manage.accounts.create';
    case MANAGE_ACCOUNTS_DELETION_ARCHIVE = 'manage.accounts.deletion-archive.show';
    case MANAGE_ACCOUNTS_DELETION_CANCEL = 'manage.accounts.deletion.destroy';
    case MANAGE_ACCOUNTS_DESTROY = 'manage.accounts.destroy';
    case MANAGE_ACCOUNTS_DISCORD_DESTROY = 'manage.accounts.discord.destroy';
    case MANAGE_ACCOUNTS_DISCORD_SYNC = 'manage.accounts.discord.sync';
    case MANAGE_ACCOUNTS_EDIT = 'manage.accounts.edit';
    case MANAGE_ACCOUNTS_EMAIL_CHANGE_APPROVE = 'manage.accounts.email-change.approve';
    case MANAGE_ACCOUNTS_INDEX = 'manage.accounts.index';
    case MANAGE_ACCOUNTS_MFA_DESTROY = 'manage.accounts.mfa.destroy';
    case MANAGE_ACCOUNTS_PLAYER_DESTROY = 'manage.accounts.player.destroy';
    case MANAGE_ACCOUNTS_PLAYERS_CREATE = 'manage.accounts.players.create';
    case MANAGE_ACCOUNTS_PLAYERS_DESTROY = 'manage.accounts.players.destroy';
    case MANAGE_ACCOUNTS_PLAYERS_STORE = 'manage.accounts.players.store';
    case MANAGE_ACCOUNTS_ROLES_INDEX = 'manage.accounts.roles.index';
    case MANAGE_ACCOUNTS_ROLES_UPDATE = 'manage.accounts.roles.update';
    case MANAGE_ACCOUNTS_SHOW = 'manage.accounts.show';
    case MANAGE_ACCOUNTS_STORE = 'manage.accounts.store';
    case MANAGE_ACCOUNTS_UPDATE = 'manage.accounts.update';

    case MANAGE_BADGES_ACCOUNTS = 'manage.badges.accounts';
    case MANAGE_BADGES_CREATE = 'manage.badges.create';
    case MANAGE_BADGES_DESTROY = 'manage.badges.destroy';
    case MANAGE_BADGES_EDIT = 'manage.badges.edit';
    case MANAGE_BADGES_INDEX = 'manage.badges.index';
    case MANAGE_BADGES_SHOW = 'manage.badges.show';
    case MANAGE_BADGES_STORE = 'manage.badges.store';
    case MANAGE_BADGES_UPDATE = 'manage.badges.update';

    case MANAGE_COSMETICS_CREATE = 'manage.cosmetics.create';
    case MANAGE_COSMETICS_EDIT = 'manage.cosmetics.edit';
    case MANAGE_COSMETICS_INDEX = 'manage.cosmetics.index';
    case MANAGE_COSMETICS_STORE = 'manage.cosmetics.store';
    case MANAGE_COSMETICS_UPDATE = 'manage.cosmetics.update';

    case MANAGE_CURRENCY_PAYMENTS_INDEX = 'manage.currency-payments.index';

    case MANAGE_DISCORD_ROLE_MAPPINGS_DESTROY = 'manage.discord-role-mappings.destroy';
    case MANAGE_DISCORD_ROLE_MAPPINGS_INDEX = 'manage.discord-role-mappings.index';
    case MANAGE_DISCORD_ROLE_MAPPINGS_STORE = 'manage.discord-role-mappings.store';
    case MANAGE_DISCORD_ROLE_MAPPINGS_UPDATE = 'manage.discord-role-mappings.update';

    case MANAGE_DONATION_PERKS_CREATE = 'manage.donation-perks.create';
    case MANAGE_DONATION_PERKS_DESTROY = 'manage.donation-perks.destroy';
    case MANAGE_DONATION_PERKS_EDIT = 'manage.donation-perks.edit';
    case MANAGE_DONATION_PERKS_INDEX = 'manage.donation-perks.index';
    case MANAGE_DONATION_PERKS_STORE = 'manage.donation-perks.store';
    case MANAGE_DONATION_PERKS_UPDATE = 'manage.donation-perks.update';

    case MANAGE_DONATIONS_CREATE = 'manage.donations.create';
    case MANAGE_DONATIONS_DESTROY = 'manage.donations.destroy';
    case MANAGE_DONATIONS_EDIT = 'manage.donations.edit';
    case MANAGE_DONATIONS_INDEX = 'manage.donations.index';
    case MANAGE_DONATIONS_SHOW = 'manage.donations.show';
    case MANAGE_DONATIONS_STORE = 'manage.donations.store';
    case MANAGE_DONATIONS_UPDATE = 'manage.donations.update';

    case MANAGE_EVENTS_CREATE = 'manage.events.create';
    case MANAGE_EVENTS_DESTROY = 'manage.events.destroy';
    case MANAGE_EVENTS_EDIT = 'manage.events.edit';
    case MANAGE_EVENTS_INDEX = 'manage.events.index';
    case MANAGE_EVENTS_STORE = 'manage.events.store';
    case MANAGE_EVENTS_UPDATE = 'manage.events.update';

    case MANAGE_HOMES_CREATE = 'manage.homes.create';
    case MANAGE_HOMES_DESTROY = 'manage.homes.destroy';
    case MANAGE_HOMES_EDIT = 'manage.homes.edit';
    case MANAGE_HOMES_INDEX = 'manage.homes.index';
    case MANAGE_HOMES_STORE = 'manage.homes.store';
    case MANAGE_HOMES_UPDATE = 'manage.homes.update';

    case MANAGE_INDEX = 'manage.index';

    case MANAGE_IP_BANS_CREATE = 'manage.ip-bans.create';
    case MANAGE_IP_BANS_DESTROY = 'manage.ip-bans.destroy';
    case MANAGE_IP_BANS_EDIT = 'manage.ip-bans.edit';
    case MANAGE_IP_BANS_INDEX = 'manage.ip-bans.index';
    case MANAGE_IP_BANS_STORE = 'manage.ip-bans.store';
    case MANAGE_IP_BANS_UPDATE = 'manage.ip-bans.update';

    case MANAGE_MILESTONES_CREATE = 'manage.milestones.create';
    case MANAGE_MILESTONES_DESTROY = 'manage.milestones.destroy';
    case MANAGE_MILESTONES_EDIT = 'manage.milestones.edit';
    case MANAGE_MILESTONES_INDEX = 'manage.milestones.index';
    case MANAGE_MILESTONES_STORE = 'manage.milestones.store';
    case MANAGE_MILESTONES_UPDATE = 'manage.milestones.update';

    case MANAGE_MINECRAFT_CONFIG_CREATE = 'manage.minecraft.config.create';
    case MANAGE_MINECRAFT_CONFIG_STORE = 'manage.minecraft.config.store';
    case MANAGE_MINECRAFT_WARPS_CREATE = 'manage.minecraft.warps.create';
    case MANAGE_MINECRAFT_WARPS_DESTROY = 'manage.minecraft.warps.destroy';
    case MANAGE_MINECRAFT_WARPS_EDIT = 'manage.minecraft.warps.edit';
    case MANAGE_MINECRAFT_WARPS_INDEX = 'manage.minecraft.warps.index';
    case MANAGE_MINECRAFT_WARPS_STORE = 'manage.minecraft.warps.store';
    case MANAGE_MINECRAFT_WARPS_UPDATE = 'manage.minecraft.warps.update';
    case MANAGE_MINECRAFT_WORLDS_CREATE = 'manage.minecraft.worlds.create';
    case MANAGE_MINECRAFT_WORLDS_DESTROY = 'manage.minecraft.worlds.destroy';
    case MANAGE_MINECRAFT_WORLDS_EDIT = 'manage.minecraft.worlds.edit';
    case MANAGE_MINECRAFT_WORLDS_INDEX = 'manage.minecraft.worlds.index';
    case MANAGE_MINECRAFT_WORLDS_STORE = 'manage.minecraft.worlds.store';
    case MANAGE_MINECRAFT_WORLDS_UPDATE = 'manage.minecraft.worlds.update';

    case MANAGE_PASSPORT_CLIENTS_CREATE = 'manage.passport-clients.create';
    case MANAGE_PASSPORT_CLIENTS_DESTROY = 'manage.passport-clients.destroy';
    case MANAGE_PASSPORT_CLIENTS_EDIT = 'manage.passport-clients.edit';
    case MANAGE_PASSPORT_CLIENTS_INDEX = 'manage.passport-clients.index';
    case MANAGE_PASSPORT_CLIENTS_REGENERATE_SECRET = 'manage.passport-clients.regenerate-secret';
    case MANAGE_PASSPORT_CLIENTS_STORE = 'manage.passport-clients.store';
    case MANAGE_PASSPORT_CLIENTS_UPDATE = 'manage.passport-clients.update';

    case MANAGE_PERKS_CREATE = 'manage.perks.create';
    case MANAGE_PERKS_DESTROY = 'manage.perks.destroy';
    case MANAGE_PERKS_EDIT = 'manage.perks.edit';
    case MANAGE_PERKS_INDEX = 'manage.perks.index';
    case MANAGE_PERKS_STORE = 'manage.perks.store';
    case MANAGE_PERKS_UPDATE = 'manage.perks.update';

    case MANAGE_PERMISSIONS_INDEX = 'manage.permissions.index';

    case MANAGE_PLAYER_BANS_CREATE = 'manage.player-bans.create';
    case MANAGE_PLAYER_BANS_DESTROY = 'manage.player-bans.destroy';
    case MANAGE_PLAYER_BANS_EDIT = 'manage.player-bans.edit';
    case MANAGE_PLAYER_BANS_INDEX = 'manage.player-bans.index';
    case MANAGE_PLAYER_BANS_STORE = 'manage.player-bans.store';
    case MANAGE_PLAYER_BANS_UPDATE = 'manage.player-bans.update';

    case MANAGE_PLAYER_MAIL_BROADCASTS_STORE = 'manage.player-mail.broadcasts.store';
    case MANAGE_PLAYER_MAIL_CREATE = 'manage.player-mail.create';
    case MANAGE_PLAYER_MAIL_INDEX = 'manage.player-mail.index';
    case MANAGE_PLAYER_MAIL_SHOW = 'manage.player-mail.show';
    case MANAGE_PLAYER_MAIL_STORE = 'manage.player-mail.store';

    case MANAGE_PLAYERS_ALIAS_REFRESH = 'manage.players.alias.refresh';
    case MANAGE_PLAYERS_AUDITS_INDEX = 'manage.players.audits.index';
    case MANAGE_PLAYERS_BANS_INDEX = 'manage.players.bans.index';
    case MANAGE_PLAYERS_CONNECTION_FLAGGED_UPDATE = 'manage.players.connection-flagged.update';
    case MANAGE_PLAYERS_CREATE = 'manage.players.create';
    case MANAGE_PLAYERS_EDIT = 'manage.players.edit';
    case MANAGE_PLAYERS_HOMES_INDEX = 'manage.players.homes.index';
    case MANAGE_PLAYERS_INDEX = 'manage.players.index';
    case MANAGE_PLAYERS_IPS_INDEX = 'manage.players.ips.index';
    case MANAGE_PLAYERS_SESSIONS_INDEX = 'manage.players.sessions.index';
    case MANAGE_PLAYERS_SHOW = 'manage.players.show';
    case MANAGE_PLAYERS_STORE = 'manage.players.store';
    case MANAGE_PLAYERS_UPDATE = 'manage.players.update';
    case MANAGE_PLAYERS_WARNINGS_INDEX = 'manage.players.warnings.index';

    case MANAGE_PRODUCTS_CREATE = 'manage.products.create';
    case MANAGE_PRODUCTS_EDIT = 'manage.products.edit';
    case MANAGE_PRODUCTS_INDEX = 'manage.products.index';
    case MANAGE_PRODUCTS_STORE = 'manage.products.store';
    case MANAGE_PRODUCTS_UPDATE = 'manage.products.update';

    case MANAGE_PURCHASES_INDEX = 'manage.purchases.index';
    case MANAGE_PURCHASES_REVOKE = 'manage.purchases.revoke';

    case MANAGE_ROLES_ACCOUNTS_INDEX = 'manage.roles.accounts.index';
    case MANAGE_ROLES_CREATE = 'manage.roles.create';
    case MANAGE_ROLES_DESTROY = 'manage.roles.destroy';
    case MANAGE_ROLES_EDIT = 'manage.roles.edit';
    case MANAGE_ROLES_INDEX = 'manage.roles.index';
    case MANAGE_ROLES_PERMISSIONS_INDEX = 'manage.roles.permissions.index';
    case MANAGE_ROLES_PERMISSIONS_UPDATE = 'manage.roles.permissions.update';
    case MANAGE_ROLES_STORE = 'manage.roles.store';
    case MANAGE_ROLES_UPDATE = 'manage.roles.update';

    case MANAGE_SERVER_TOKENS_CREATE = 'manage.server-tokens.create';
    case MANAGE_SERVER_TOKENS_DESTROY = 'manage.server-tokens.destroy';
    case MANAGE_SERVER_TOKENS_EDIT = 'manage.server-tokens.edit';
    case MANAGE_SERVER_TOKENS_INDEX = 'manage.server-tokens.index';
    case MANAGE_SERVER_TOKENS_STORE = 'manage.server-tokens.store';
    case MANAGE_SERVER_TOKENS_UPDATE = 'manage.server-tokens.update';

    case MANAGE_SERVERS_CREATE = 'manage.servers.create';
    case MANAGE_SERVERS_DESTROY = 'manage.servers.destroy';
    case MANAGE_SERVERS_EDIT = 'manage.servers.edit';
    case MANAGE_SERVERS_INDEX = 'manage.servers.index';
    case MANAGE_SERVERS_STORE = 'manage.servers.store';
    case MANAGE_SERVERS_UPDATE = 'manage.servers.update';

    case MANAGE_SHOP_ITEMS_CREATE = 'manage.shop-items.create';
    case MANAGE_SHOP_ITEMS_EDIT = 'manage.shop-items.edit';
    case MANAGE_SHOP_ITEMS_INDEX = 'manage.shop-items.index';
    case MANAGE_SHOP_ITEMS_STORE = 'manage.shop-items.store';
    case MANAGE_SHOP_ITEMS_UPDATE = 'manage.shop-items.update';

    case MANAGE_TROPHIES_ACCOUNTS_SEARCH = 'manage.trophies.accounts.search';
    case MANAGE_TROPHIES_CREATE = 'manage.trophies.create';
    case MANAGE_TROPHIES_DESTROY = 'manage.trophies.destroy';
    case MANAGE_TROPHIES_EDIT = 'manage.trophies.edit';
    case MANAGE_TROPHIES_INDEX = 'manage.trophies.index';
    case MANAGE_TROPHIES_STORE = 'manage.trophies.store';
    case MANAGE_TROPHIES_UPDATE = 'manage.trophies.update';

    case MANAGE_WARNINGS_CREATE = 'manage.warnings.create';
    case MANAGE_WARNINGS_DESTROY = 'manage.warnings.destroy';
    case MANAGE_WARNINGS_EDIT = 'manage.warnings.edit';
    case MANAGE_WARNINGS_INDEX = 'manage.warnings.index';
    case MANAGE_WARNINGS_STORE = 'manage.warnings.store';
    case MANAGE_WARNINGS_UPDATE = 'manage.warnings.update';

    case REVIEW_BAN_APPEALS_INDEX = 'review.ban-appeals.index';
    case REVIEW_BAN_APPEALS_SHOW = 'review.ban-appeals.show';
    case REVIEW_BAN_APPEALS_UPDATE = 'review.ban-appeals.update';

    case REVIEW_BUILDER_RANKS_APPROVE = 'review.builder-ranks.approve';
    case REVIEW_BUILDER_RANKS_DENY = 'review.builder-ranks.deny';
    case REVIEW_BUILDER_RANKS_DISCUSSION_MESSAGES = 'review.builder-ranks.discussion-messages';
    case REVIEW_BUILDER_RANKS_INDEX = 'review.builder-ranks.index';
    case REVIEW_BUILDER_RANKS_SHOW = 'review.builder-ranks.show';

    case REVIEW_INDEX = 'review.index';

    case REVIEW_PLAYER_REPORTS_ASSIGNABLE_ACCOUNTS_SEARCH = 'review.player-reports.assignable-accounts.search';
    case REVIEW_PLAYER_REPORTS_ASSIGNEES_SELF = 'review.player-reports.assignees.self';
    case REVIEW_PLAYER_REPORTS_ASSIGNEES_UPDATE = 'review.player-reports.assignees.update';
    case REVIEW_PLAYER_REPORTS_ATTACHMENTS_DOWNLOAD = 'review.player-reports.attachments.download';
    case REVIEW_PLAYER_REPORTS_ATTACHMENTS_PREVIEW = 'review.player-reports.attachments.preview';
    case REVIEW_PLAYER_REPORTS_COMPLETE = 'review.player-reports.complete';
    case REVIEW_PLAYER_REPORTS_DESTROY = 'review.player-reports.destroy';
    case REVIEW_PLAYER_REPORTS_INDEX = 'review.player-reports.index';
    case REVIEW_PLAYER_REPORTS_SHOW = 'review.player-reports.show';
    case REVIEW_PLAYER_REPORTS_VISIBILITY_UPDATE = 'review.player-reports.visibility.update';

    case REVIEW_SECURITY_ALERTS_ASSIGN_SELF = 'review.security-alerts.assign-self';
    case REVIEW_SECURITY_ALERTS_CLOSE = 'review.security-alerts.close';
    case REVIEW_SECURITY_ALERTS_INDEX = 'review.security-alerts.index';
    case REVIEW_SECURITY_ALERTS_INVESTIGATE = 'review.security-alerts.investigate';
    case REVIEW_SECURITY_ALERTS_NOTES_DESTROY = 'review.security-alerts.notes.destroy';
    case REVIEW_SECURITY_ALERTS_NOTES_STORE = 'review.security-alerts.notes.store';
    case REVIEW_SECURITY_ALERTS_REOPEN = 'review.security-alerts.reopen';
    case REVIEW_SECURITY_ALERTS_SHOW = 'review.security-alerts.show';
    case REVIEW_SECURITY_ALERTS_UNASSIGN = 'review.security-alerts.unassign';

    case REVIEW_STAFF_APPLICATIONS_APPROVE = 'review.staff-applications.approve';
    case REVIEW_STAFF_APPLICATIONS_DENY = 'review.staff-applications.deny';
    case REVIEW_STAFF_APPLICATIONS_DISCUSSION_MESSAGES = 'review.staff-applications.discussion-messages';
    case REVIEW_STAFF_APPLICATIONS_INDEX = 'review.staff-applications.index';
    case REVIEW_STAFF_APPLICATIONS_SHOW = 'review.staff-applications.show';

    case AUDITING_ACTIVITY_AUDIT_SHOW = 'auditing.activity.audit.show';
    case AUDITING_ACTIVITY_INDEX = 'auditing.activity.index';

    case AUDITING_BACKGROUND_JOBS_JOBS = 'auditing.background-jobs.jobs';
    case AUDITING_BACKGROUND_JOBS_OVERVIEW = 'auditing.background-jobs.overview';
    case AUDITING_BACKGROUND_JOBS_RETRY = 'auditing.background-jobs.retry';
    case AUDITING_BACKGROUND_JOBS_RETRY_MANY = 'auditing.background-jobs.retry-many';
    case AUDITING_BACKGROUND_JOBS_RUNS = 'auditing.background-jobs.runs';
    case AUDITING_BACKGROUND_JOBS_SCHEDULED_TASKS = 'auditing.background-jobs.scheduled-tasks';
    case AUDITING_BACKGROUND_JOBS_SCHEDULED_TASKS_QUEUE = 'auditing.background-jobs.scheduled-tasks.queue';
    case AUDITING_BACKGROUND_JOBS_SHOW = 'auditing.background-jobs.show';

    case AUDITING_COMMAND_EXECUTIONS_INDEX = 'auditing.command-executions.index';

    case AUDITING_INDEX = 'auditing.index';

    case AUDITING_ITEM_CONTENT_AUDITS_INDEX = 'auditing.item-content-audits.index';

    case AUDITING_OP_ELEVATIONS_INDEX = 'auditing.op-elevations.index';
    case AUDITING_OP_ELEVATIONS_SHOW = 'auditing.op-elevations.show';

    case ANALYZE_COMMAND_USAGE = 'analyze.command-usage';
    case ANALYZE_INDEX = 'analyze.index';
    case ANALYZE_MONETIZATION = 'analyze.monetization';
    case ANALYZE_NEW_PLAYERS = 'analyze.new-players';
    case ANALYZE_PLAYER_RETENTION = 'analyze.player-retention';
    case ANALYZE_SERVER = 'analyze.server';
    case ANALYZE_WORLDS_AND_WARPS = 'analyze.worlds-and-warps';
}
