/*M!999999\- enable the sandbox mode */ 
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;
DROP TABLE IF EXISTS `account_activations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `account_activations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `token` varchar(191) NOT NULL,
  `account_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `account_activations_account_id_foreign` (`account_id`),
  KEY `account_activations_token_index` (`token`),
  CONSTRAINT `account_activations_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `account_email_changes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `account_email_changes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `account_id` bigint(20) unsigned NOT NULL,
  `token` varchar(191) NOT NULL,
  `email` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `account_email_changes_token_email_previous_email_new_index` (`token`,`email`),
  KEY `account_email_changes_account_id_foreign` (`account_id`),
  CONSTRAINT `account_email_changes_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `account_password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `account_password_resets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(191) NOT NULL,
  `token` varchar(191) NOT NULL,
  `created_at_tmp` timestamp NULL DEFAULT NULL,
  `account_id` bigint(20) unsigned NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `account_password_resets_email_index` (`email`),
  KEY `account_password_resets_account_id_foreign` (`account_id`),
  CONSTRAINT `account_password_resets_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `accounts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(191) NOT NULL,
  `password` varchar(191) NOT NULL,
  `remember_token` varchar(60) DEFAULT NULL,
  `last_login_ip` varchar(45) DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `username` varchar(191) DEFAULT NULL,
  `activated` tinyint(1) NOT NULL DEFAULT 0,
  `totp_secret` text DEFAULT NULL,
  `totp_backup_code` text DEFAULT NULL,
  `is_totp_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `totp_last_used` int(11) DEFAULT NULL,
  `stripe_id` varchar(191) DEFAULT NULL,
  `pm_type` varchar(191) DEFAULT NULL,
  `pm_last_four` varchar(4) DEFAULT NULL,
  `trial_ends_at` timestamp NULL DEFAULT NULL,
  `terms_accepted` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `accounts_stripe_id_index` (`stripe_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `audit_commands`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_commands` (
  `id` uuid NOT NULL,
  `command` varchar(191) NOT NULL,
  `actor` varchar(191) NOT NULL,
  `player_id` bigint(20) unsigned DEFAULT NULL,
  `ip` varchar(45) NOT NULL,
  `meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta`)),
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_commands_player_id_foreign` (`player_id`),
  CONSTRAINT `audit_commands_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `audits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `audits` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_type` varchar(191) DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `event` varchar(191) NOT NULL,
  `auditable_type` varchar(191) NOT NULL,
  `auditable_id` bigint(20) unsigned NOT NULL,
  `old_values` text DEFAULT NULL,
  `new_values` text DEFAULT NULL,
  `url` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(1023) DEFAULT NULL,
  `tags` varchar(191) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `audits_auditable_type_auditable_id_index` (`auditable_type`,`auditable_id`),
  KEY `audits_user_id_user_type_index` (`user_id`,`user_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `background_job_runs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `background_job_runs` (
  `id` uuid NOT NULL,
  `queue_job_id` varchar(191) DEFAULT NULL,
  `job_name` varchar(191) NOT NULL,
  `job_type` varchar(40) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'queued',
  `queue` varchar(191) DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `attempts` int(10) unsigned NOT NULL DEFAULT 0,
  `max_attempts` int(10) unsigned DEFAULT NULL,
  `queued_at` datetime(6) DEFAULT NULL,
  `started_at` datetime(6) DEFAULT NULL,
  `completed_at` datetime(6) DEFAULT NULL,
  `failed_at` datetime(6) DEFAULT NULL,
  `duration_ms` int(10) unsigned DEFAULT NULL,
  `exception_class` varchar(191) DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `created_at` timestamp(6) NULL DEFAULT NULL,
  `updated_at` timestamp(6) NULL DEFAULT NULL,
  `failed_job_uuid` varchar(191) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `background_job_runs_completed_at_status_index` (`completed_at`,`status`),
  KEY `background_job_runs_job_type_completed_at_index` (`job_type`,`completed_at`),
  KEY `background_job_runs_status_queued_at_index` (`status`,`queued_at`),
  KEY `background_job_runs_queue_index` (`queue`),
  KEY `background_job_runs_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `badges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `badges` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `display_name` varchar(191) NOT NULL,
  `unicode_icon` varchar(191) NOT NULL,
  `list_hidden` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `badges_pivot`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `badges_pivot` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `badge_id` varchar(191) NOT NULL,
  `account_id` varchar(191) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `ban_appeals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ban_appeals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `game_ban_id` bigint(20) unsigned DEFAULT NULL,
  `account_id` int(10) unsigned DEFAULT NULL,
  `minecraft_uuid` varchar(191) NOT NULL,
  `email` varchar(191) DEFAULT NULL,
  `date_of_ban` varchar(191) DEFAULT NULL,
  `ban_reason` text DEFAULT NULL,
  `unban_reason` text NOT NULL,
  `status` enum('pending','accepted_unban','accepted_tempban','denied') NOT NULL,
  `decision_note` text DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `decider_player_minecraft_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ban_appeals_game_ban_id_foreign` (`game_ban_id`),
  KEY `ban_appeals_decider_player_minecraft_id_foreign` (`decider_player_minecraft_id`),
  CONSTRAINT `ban_appeals_decider_player_minecraft_id_foreign` FOREIGN KEY (`decider_player_minecraft_id`) REFERENCES `players` (`id`),
  CONSTRAINT `ban_appeals_game_ban_id_foreign` FOREIGN KEY (`game_ban_id`) REFERENCES `game_player_bans` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `builder_rank_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `builder_rank_applications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `account_id` int(10) unsigned NOT NULL,
  `minecraft_alias` varchar(191) NOT NULL,
  `current_builder_rank` varchar(191) NOT NULL,
  `build_location` varchar(191) NOT NULL,
  `build_description` text NOT NULL,
  `additional_notes` text DEFAULT NULL,
  `status` enum('pending','approved','denied') NOT NULL,
  `denied_reason` text DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `next_reminder_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `command_executions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `command_executions` (
  `id` uuid NOT NULL,
  `elevation_id` bigint(20) unsigned DEFAULT NULL,
  `actor_type` varchar(32) NOT NULL,
  `command_root` varchar(191) NOT NULL,
  `command_input` text DEFAULT NULL,
  `was_op` tinyint(1) NOT NULL,
  `outcome` varchar(32) NOT NULL,
  `created_at` timestamp NOT NULL,
  `player_id` bigint(20) unsigned DEFAULT NULL,
  `world_uuid` varchar(36) DEFAULT NULL,
  `x` double DEFAULT NULL,
  `y` double DEFAULT NULL,
  `z` double DEFAULT NULL,
  `pitch` double DEFAULT NULL,
  `yaw` double DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `command_executions_elevation_id_created_at_index` (`elevation_id`,`created_at`),
  KEY `command_executions_command_root_created_at_index` (`command_root`,`created_at`),
  KEY `command_executions_player_id_created_at_index` (`player_id`,`created_at`),
  CONSTRAINT `command_executions_elevation_id_foreign` FOREIGN KEY (`elevation_id`) REFERENCES `player_op_elevations` (`id`),
  CONSTRAINT `command_executions_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `discord_role_mappings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `discord_role_mappings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `guild_id` varchar(20) NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  `discord_role_id` varchar(20) NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `discord_role_mappings_guild_id_role_id_unique` (`guild_id`,`role_id`),
  UNIQUE KEY `discord_role_mappings_guild_id_discord_role_id_unique` (`guild_id`,`discord_role_id`),
  KEY `discord_role_mappings_role_id_foreign` (`role_id`),
  CONSTRAINT `discord_role_mappings_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `donation_perks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `donation_perks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `donation_id` bigint(20) unsigned NOT NULL,
  `donation_tier_id` bigint(20) unsigned DEFAULT NULL,
  `account_id` bigint(20) unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `donation_perks_donation_id_foreign` (`donation_id`),
  KEY `donation_perks_account_id_foreign` (`account_id`),
  KEY `donation_perks_donation_tier_id_foreign` (`donation_tier_id`),
  CONSTRAINT `donation_perks_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`),
  CONSTRAINT `donation_perks_donation_id_foreign` FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`),
  CONSTRAINT `donation_perks_donation_tier_id_foreign` FOREIGN KEY (`donation_tier_id`) REFERENCES `donation_tiers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `donation_tiers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `donation_tiers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `donation_tiers_group_id_foreign` (`role_id`),
  CONSTRAINT `donation_tiers_group_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `donations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `donations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `account_id` bigint(20) unsigned DEFAULT NULL,
  `payment_id` bigint(20) unsigned DEFAULT NULL,
  `amount` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `donations_perks_end_at_amount_index` (`amount`),
  KEY `donations_account_id_foreign` (`account_id`),
  KEY `donations_payment_id_foreign` (`payment_id`),
  CONSTRAINT `donations_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`),
  CONSTRAINT `donations_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `external_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `external_accounts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `account_id` bigint(20) unsigned NOT NULL,
  `provider` varchar(32) NOT NULL,
  `provider_user_id` varchar(20) NOT NULL,
  `username` varchar(100) DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `external_accounts_provider_provider_user_id_unique` (`provider`,`provider_user_id`),
  UNIQUE KEY `external_accounts_account_id_provider_unique` (`account_id`,`provider`),
  CONSTRAINT `external_accounts_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(191) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `game_ip_bans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `game_ip_bans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `banner_player_id` int(10) unsigned NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `reason` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `unbanned_at` timestamp NULL DEFAULT NULL,
  `unbanner_player_id` bigint(20) unsigned DEFAULT NULL,
  `unban_type` varchar(191) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `game_ip_bans_unbanner_player_id_foreign` (`unbanner_player_id`),
  KEY `game_ip_bans_ip_address_index` (`ip_address`),
  CONSTRAINT `game_ip_bans_unbanner_player_id_foreign` FOREIGN KEY (`unbanner_player_id`) REFERENCES `players` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `game_player_bans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `game_player_bans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `banned_player_id` int(10) unsigned NOT NULL,
  `banned_alias_at_time` varchar(191) NOT NULL COMMENT 'Alias of the player at ban time for logging purposes',
  `banner_player_id` int(10) unsigned DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `additional_info` text DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL COMMENT 'Date that this ban auto-expires on',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `unbanned_at` timestamp NULL DEFAULT NULL,
  `unbanner_player_id` bigint(20) unsigned DEFAULT NULL,
  `unban_type` varchar(191) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `game_network_bans_unbanner_player_id_foreign` (`unbanner_player_id`),
  CONSTRAINT `game_network_bans_unbanner_player_id_foreign` FOREIGN KEY (`unbanner_player_id`) REFERENCES `players` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `item_content_audits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `item_content_audits` (
  `id` uuid NOT NULL,
  `server_id` bigint(20) unsigned NOT NULL,
  `event_id` uuid NOT NULL,
  `occurred_at` datetime(6) NOT NULL,
  `player_uuid` varchar(36) NOT NULL,
  `player_name` varchar(64) DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`metadata`)),
  `moderation_status` varchar(16) NOT NULL DEFAULT 'pending',
  `created_at` timestamp(6) NULL DEFAULT NULL,
  `updated_at` timestamp(6) NULL DEFAULT NULL,
  `content_version_id` uuid NOT NULL,
  `object_type` varchar(32) NOT NULL,
  `security_alert_id` uuid DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `item_content_audits_server_id_event_id_unique` (`server_id`,`event_id`),
  KEY `item_content_audits_player_uuid_occurred_at_index` (`player_uuid`,`occurred_at`),
  KEY `item_content_audits_content_version_id_created_at_index` (`content_version_id`,`created_at`),
  KEY `item_content_audits_security_alert_id_index` (`security_alert_id`),
  KEY `item_content_audits_moderation_status_created_at_index` (`moderation_status`,`created_at`),
  CONSTRAINT `item_content_audits_content_version_id_foreign` FOREIGN KEY (`content_version_id`) REFERENCES `item_content_versions` (`id`),
  CONSTRAINT `item_content_audits_security_alert_id_foreign` FOREIGN KEY (`security_alert_id`) REFERENCES `security_alerts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `item_content_audits_server_id_foreign` FOREIGN KEY (`server_id`) REFERENCES `servers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `item_content_moderation_outbox`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `item_content_moderation_outbox` (
  `audit_id` uuid NOT NULL,
  `status` varchar(16) NOT NULL DEFAULT 'pending',
  `attempt_count` int(10) unsigned NOT NULL DEFAULT 0,
  `dispatched_at` datetime(6) DEFAULT NULL,
  `attempt_token` uuid DEFAULT NULL,
  `next_attempt_at` datetime(6) NOT NULL,
  `processing_started_at` datetime(6) DEFAULT NULL,
  `last_error` text DEFAULT NULL,
  `created_at` timestamp(6) NULL DEFAULT NULL,
  `updated_at` timestamp(6) NULL DEFAULT NULL,
  PRIMARY KEY (`audit_id`),
  KEY `item_content_moderation_outbox_status_next_attempt_at_index` (`status`,`next_attempt_at`),
  KEY `item_content_moderation_outbox_status_updated_at_index` (`status`,`updated_at`),
  CONSTRAINT `item_content_moderation_outbox_audit_id_foreign` FOREIGN KEY (`audit_id`) REFERENCES `item_content_audits` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `item_content_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `item_content_versions` (
  `id` uuid NOT NULL,
  `server_id` bigint(20) unsigned NOT NULL,
  `content_hash` char(64) NOT NULL,
  `content_type` varchar(32) NOT NULL,
  `content` longtext DEFAULT NULL,
  `content_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`content_fields`)),
  `last_seen_at` datetime(6) NOT NULL,
  `occurrence_count` bigint(20) unsigned NOT NULL DEFAULT 0,
  `scan_status` varchar(16) NOT NULL DEFAULT 'pending',
  `findings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`findings`)),
  `moderation_results` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`moderation_results`)),
  `severity` varchar(16) DEFAULT NULL,
  `content_expires_at` datetime(6) DEFAULT NULL,
  `body_expired_at` datetime(6) DEFAULT NULL,
  `created_at` timestamp(6) NULL DEFAULT NULL,
  `updated_at` timestamp(6) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `item_content_versions_server_id_content_hash_content_type_unique` (`server_id`,`content_hash`,`content_type`),
  KEY `item_content_versions_scan_status_last_seen_at_index` (`scan_status`,`last_seen_at`),
  KEY `item_content_versions_content_expires_at_index` (`content_expires_at`),
  CONSTRAINT `item_content_versions_server_id_foreign` FOREIGN KEY (`server_id`) REFERENCES `servers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(191) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(191) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `minecraft_build_votes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `minecraft_build_votes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `player_id` bigint(20) unsigned NOT NULL,
  `build_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `minecraft_build_votes_build_id_foreign` (`build_id`),
  KEY `minecraft_build_votes_player_id_foreign` (`player_id`),
  CONSTRAINT `minecraft_build_votes_build_id_foreign` FOREIGN KEY (`build_id`) REFERENCES `minecraft_builds` (`id`),
  CONSTRAINT `minecraft_build_votes_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `minecraft_builds`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `minecraft_builds` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `player_id` bigint(20) unsigned NOT NULL,
  `name` varchar(191) NOT NULL,
  `description` text DEFAULT NULL,
  `lore` text DEFAULT NULL,
  `votes` int(11) NOT NULL DEFAULT 0,
  `world` varchar(191) NOT NULL,
  `x` double NOT NULL,
  `y` double NOT NULL,
  `z` double NOT NULL,
  `pitch` double NOT NULL,
  `yaw` double NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `minecraft_builds_player_id_foreign` (`player_id`),
  CONSTRAINT `minecraft_builds_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `minecraft_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `minecraft_config` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `config` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`config`)),
  `version` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `minecraft_homes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `minecraft_homes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `player_id` bigint(20) unsigned NOT NULL,
  `name` varchar(191) NOT NULL,
  `world` varchar(191) NOT NULL,
  `x` double NOT NULL,
  `y` double NOT NULL,
  `z` double NOT NULL,
  `pitch` double NOT NULL,
  `yaw` double NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `minecraft_homes_player_id_foreign` (`player_id`),
  CONSTRAINT `minecraft_homes_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `minecraft_player_ips`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `minecraft_player_ips` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) NOT NULL,
  `player_id` bigint(20) unsigned NOT NULL,
  `times_connected` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `minecraft_player_ips_player_id_ip_unique` (`player_id`,`ip`),
  KEY `minecraft_player_ips_ip_index` (`ip`),
  CONSTRAINT `minecraft_player_ips_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `minecraft_player_kills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `minecraft_player_kills` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `player_id` bigint(20) unsigned NOT NULL,
  `victim_player_id` bigint(20) unsigned NOT NULL,
  `weapon` varchar(100) DEFAULT NULL,
  `killed_at` datetime NOT NULL,
  `event_id` uuid DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `minecraft_player_kills_event_id_unique` (`event_id`),
  KEY `minecraft_player_kills_player_id_killed_at_index` (`player_id`,`killed_at`),
  KEY `minecraft_player_kills_victim_player_id_killed_at_index` (`victim_player_id`,`killed_at`),
  CONSTRAINT `minecraft_player_kills_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE,
  CONSTRAINT `minecraft_player_kills_victim_player_id_foreign` FOREIGN KEY (`victim_player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `minecraft_player_nickname_changes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `minecraft_player_nickname_changes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `player_id` bigint(20) unsigned NOT NULL,
  `new_nickname` varchar(191) DEFAULT NULL,
  `changed_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `minecraft_player_nickname_changes_player_id_changed_at_index` (`player_id`,`changed_at`),
  CONSTRAINT `minecraft_player_nickname_changes_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `minecraft_player_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `minecraft_player_sessions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `player_id` bigint(20) unsigned NOT NULL,
  `seconds` int(11) NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `minecraft_player_sessions_starts_at_ends_at_index` (`starts_at`,`ends_at`),
  KEY `minecraft_player_sessions_player_id_starts_at_id_index` (`player_id`,`starts_at`,`id`),
  CONSTRAINT `minecraft_player_sessions_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `minecraft_player_world_times`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `minecraft_player_world_times` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `player_id` bigint(20) unsigned NOT NULL,
  `world_uuid` varchar(36) NOT NULL,
  `creative_time` int(10) unsigned NOT NULL DEFAULT 0,
  `survival_time` int(10) unsigned NOT NULL DEFAULT 0,
  `adventure_time` int(10) unsigned NOT NULL DEFAULT 0,
  `spectator_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `minecraft_player_world_times_player_id_world_uuid_unique` (`player_id`,`world_uuid`),
  CONSTRAINT `minecraft_player_world_times_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `minecraft_registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `minecraft_registrations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(191) NOT NULL,
  `minecraft_uuid` varchar(191) NOT NULL,
  `minecraft_alias` varchar(191) NOT NULL,
  `code` varchar(6) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `minecraft_votes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `minecraft_votes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `server_id` bigint(20) unsigned DEFAULT NULL,
  `player_id` bigint(20) unsigned NOT NULL,
  `event_id` uuid NOT NULL,
  `service_name` varchar(191) NOT NULL,
  `address` varchar(191) NOT NULL,
  `source_timestamp` bigint(20) unsigned NOT NULL,
  `voted_at` datetime NOT NULL,
  `additional_data` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `minecraft_votes_event_id_unique` (`event_id`),
  KEY `minecraft_votes_server_id_voted_at_index` (`server_id`,`voted_at`),
  KEY `minecraft_votes_player_id_voted_at_index` (`player_id`,`voted_at`),
  CONSTRAINT `minecraft_votes_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`),
  CONSTRAINT `minecraft_votes_server_id_foreign` FOREIGN KEY (`server_id`) REFERENCES `servers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `minecraft_warps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `minecraft_warps` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `world` varchar(191) NOT NULL,
  `x` double NOT NULL,
  `y` double NOT NULL,
  `z` double NOT NULL,
  `pitch` double NOT NULL,
  `yaw` double NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `minecraft_warps_name_index` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `oauth_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `oauth_access_tokens` (
  `id` char(80) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `client_id` bigint(20) unsigned NOT NULL,
  `name` varchar(191) DEFAULT NULL,
  `scopes` text DEFAULT NULL,
  `revoked` tinyint(1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `oauth_access_tokens_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `oauth_auth_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `oauth_auth_codes` (
  `id` char(80) NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `client_id` bigint(20) unsigned NOT NULL,
  `scopes` text DEFAULT NULL,
  `revoked` tinyint(1) NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `oauth_auth_codes_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `oauth_clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `oauth_clients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `owner_type` varchar(191) DEFAULT NULL,
  `owner_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(191) NOT NULL,
  `secret` varchar(191) DEFAULT NULL,
  `provider` varchar(191) DEFAULT NULL,
  `redirect_uris` text NOT NULL,
  `grant_types` text NOT NULL,
  `revoked` tinyint(1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `oauth_clients_owner_type_owner_id_index` (`owner_type`,`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `oauth_device_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `oauth_device_codes` (
  `id` char(80) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `client_id` bigint(20) unsigned NOT NULL,
  `user_code` char(8) NOT NULL,
  `scopes` text NOT NULL,
  `revoked` tinyint(1) NOT NULL,
  `user_approved_at` datetime DEFAULT NULL,
  `last_polled_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `oauth_device_codes_user_code_unique` (`user_code`),
  KEY `oauth_device_codes_user_id_index` (`user_id`),
  KEY `oauth_device_codes_client_id_index` (`client_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `oauth_refresh_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `oauth_refresh_tokens` (
  `id` char(80) NOT NULL,
  `access_token_id` char(80) NOT NULL,
  `revoked` tinyint(1) NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `oauth_refresh_tokens_access_token_id_index` (`access_token_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `passport_migration_created_tables`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `passport_migration_created_tables` (
  `migration` varchar(191) NOT NULL,
  PRIMARY KEY (`migration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `account_id` bigint(20) unsigned DEFAULT NULL,
  `stripe_price` varchar(191) DEFAULT NULL,
  `stripe_product` varchar(191) DEFAULT NULL,
  `paid_currency` varchar(3) NOT NULL,
  `paid_unit_amount` int(11) NOT NULL,
  `original_currency` varchar(3) NOT NULL,
  `original_unit_amount` int(11) NOT NULL,
  `unit_quantity` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payments_stripe_price_stripe_product_index` (`stripe_price`,`stripe_product`),
  KEY `payments_account_id_foreign` (`account_id`),
  CONSTRAINT `payments_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `permissions_name_index` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(191) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` varchar(191) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `player_mail_broadcasts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `player_mail_broadcasts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `status` varchar(20) NOT NULL DEFAULT 'queued',
  `max_player_id` int(10) unsigned NOT NULL DEFAULT 0,
  `last_player_id` int(10) unsigned NOT NULL DEFAULT 0,
  `recipients_count` bigint(20) unsigned NOT NULL DEFAULT 0,
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `mail_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `player_mail_broadcasts_mail_id_unique` (`mail_id`),
  KEY `player_mail_broadcasts_recovery_idx` (`status`,`updated_at`),
  CONSTRAINT `player_mail_broadcasts_mail_id_foreign` FOREIGN KEY (`mail_id`) REFERENCES `player_mails` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `player_mail_recipients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `player_mail_recipients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `player_id` bigint(20) unsigned NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `received_at` timestamp NOT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `mail_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `player_mail_recipients_mail_player_unique` (`mail_id`,`player_id`),
  KEY `player_mail_recipients_inbox_idx` (`player_id`,`deleted_at`,`received_at`,`mail_id`),
  KEY `player_mail_recipients_unread_idx` (`player_id`,`deleted_at`,`read_at`),
  CONSTRAINT `player_mail_recipients_mail_id_foreign` FOREIGN KEY (`mail_id`) REFERENCES `player_mails` (`id`) ON DELETE CASCADE,
  CONSTRAINT `player_mail_recipients_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `player_mails`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `player_mails` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sender_player_id` bigint(20) unsigned DEFAULT NULL,
  `sender_name` varchar(191) NOT NULL,
  `created_by_account_id` bigint(20) unsigned DEFAULT NULL,
  `category` varchar(20) NOT NULL,
  `subject` varchar(191) NOT NULL,
  `body` mediumtext NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `player_mails_category_created_idx` (`category`,`created_at`),
  KEY `player_mails_created_by_account_id_foreign` (`created_by_account_id`),
  KEY `player_mails_sender_player_id_foreign` (`sender_player_id`),
  CONSTRAINT `player_mails_created_by_account_id_foreign` FOREIGN KEY (`created_by_account_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `player_mails_sender_player_id_foreign` FOREIGN KEY (`sender_player_id`) REFERENCES `players` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `player_op_elevations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `player_op_elevations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `player_id` bigint(20) unsigned NOT NULL,
  `reason` varchar(191) NOT NULL,
  `started_at` datetime NOT NULL,
  `ended_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `player_op_elevations_ended_at_index` (`ended_at`),
  KEY `player_op_elevations_player_id_foreign` (`player_id`),
  CONSTRAINT `player_op_elevations_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `player_report_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `player_report_assignments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `player_report_id` bigint(20) unsigned NOT NULL,
  `account_id` bigint(20) unsigned NOT NULL,
  `assigned_by_account_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `player_report_assignments_player_report_id_account_id_unique` (`player_report_id`,`account_id`),
  KEY `player_report_assignments_account_id_foreign` (`account_id`),
  KEY `player_report_assignments_assigned_by_account_id_foreign` (`assigned_by_account_id`),
  CONSTRAINT `player_report_assignments_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `player_report_assignments_assigned_by_account_id_foreign` FOREIGN KEY (`assigned_by_account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `player_report_assignments_player_report_id_foreign` FOREIGN KEY (`player_report_id`) REFERENCES `player_reports` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `player_report_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `player_report_attachments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `player_report_id` bigint(20) unsigned NOT NULL,
  `path` varchar(191) NOT NULL,
  `original_name` varchar(191) NOT NULL,
  `mime_type` varchar(127) NOT NULL,
  `file_size` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `player_report_attachments_player_report_id_foreign` (`player_report_id`),
  CONSTRAINT `player_report_attachments_player_report_id_foreign` FOREIGN KEY (`player_report_id`) REFERENCES `player_reports` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `player_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `player_reports` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reporter_account_id` bigint(20) unsigned DEFAULT NULL,
  `reporter_name` varchar(191) NOT NULL,
  `reporter_contact` varchar(191) NOT NULL,
  `reporter_email` varchar(191) DEFAULT NULL,
  `reported_player_name` varchar(191) NOT NULL,
  `subject` varchar(150) NOT NULL,
  `details` text NOT NULL,
  `visibility` varchar(24) NOT NULL DEFAULT 'standard',
  `status` varchar(24) NOT NULL DEFAULT 'open',
  `completion_message` text DEFAULT NULL,
  `resolved_by_account_id` bigint(20) unsigned DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `player_reports_reporter_account_id_foreign` (`reporter_account_id`),
  KEY `player_reports_resolved_by_account_id_foreign` (`resolved_by_account_id`),
  KEY `player_reports_visibility_status_created_at_index` (`visibility`,`status`,`created_at`),
  CONSTRAINT `player_reports_reporter_account_id_foreign` FOREIGN KEY (`reporter_account_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `player_reports_resolved_by_account_id_foreign` FOREIGN KEY (`resolved_by_account_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `player_warnings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `player_warnings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `warned_player_id` int(10) unsigned NOT NULL,
  `warner_player_id` int(10) unsigned DEFAULT NULL,
  `reason` text NOT NULL,
  `additional_info` text DEFAULT NULL,
  `weight` int(11) NOT NULL COMMENT 'How many points the infraction is worth',
  `is_acknowledged` tinyint(1) NOT NULL DEFAULT 0,
  `acknowledged_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `players`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `players` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(60) NOT NULL,
  `alias` varchar(191) DEFAULT NULL,
  `nickname` varchar(191) DEFAULT NULL,
  `muted` tinyint(1) NOT NULL DEFAULT 0,
  `walk_speed` double NOT NULL DEFAULT 1,
  `fly_speed` double NOT NULL DEFAULT 1,
  `blocks_travelled` int(11) NOT NULL DEFAULT 0,
  `blocks_destroyed` int(11) NOT NULL DEFAULT 0,
  `blocks_placed` int(11) NOT NULL DEFAULT 0,
  `play_time` int(11) NOT NULL DEFAULT 0,
  `afk_time` int(11) NOT NULL DEFAULT 0,
  `sessions` int(11) NOT NULL DEFAULT 0,
  `account_id` bigint(20) unsigned DEFAULT NULL,
  `last_seen_at` datetime DEFAULT NULL,
  `last_connected_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `teleport_mode` varchar(191) NOT NULL DEFAULT 'request',
  `move_mode` varchar(191) NOT NULL DEFAULT 'walk',
  `last_location_world_uuid` varchar(36) DEFAULT NULL,
  `last_location_x` double DEFAULT NULL,
  `last_location_y` double DEFAULT NULL,
  `last_location_z` double DEFAULT NULL,
  `last_location_pitch` double DEFAULT NULL,
  `last_location_yaw` double DEFAULT NULL,
  `deaths` int(10) unsigned NOT NULL DEFAULT 0,
  `mob_kills` int(10) unsigned NOT NULL DEFAULT 0,
  `player_kills` int(10) unsigned NOT NULL DEFAULT 0,
  `connection_flagged` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `players_minecraft_uuid_unique` (`uuid`),
  KEY `players_minecraft_uuid_index` (`uuid`),
  KEY `players_minecraft_account_id_foreign` (`account_id`),
  CONSTRAINT `players_minecraft_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `alias` varchar(191) DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `is_admin` tinyint(1) NOT NULL DEFAULT 0,
  `minecraft_name` varchar(191) DEFAULT NULL,
  `minecraft_display_name` varchar(191) DEFAULT NULL,
  `minecraft_hover_text` varchar(191) DEFAULT NULL,
  `display_priority` int(11) DEFAULT NULL,
  `role_type` varchar(191) DEFAULT NULL,
  `additional_homes` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `roles_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles_accounts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `role_id` bigint(20) unsigned NOT NULL,
  `account_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `groups_accounts_group_id_foreign` (`role_id`),
  KEY `groups_accounts_account_id_foreign` (`account_id`),
  CONSTRAINT `groups_accounts_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `groups_accounts_group_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `roles_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles_permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `role_id` bigint(20) unsigned NOT NULL,
  `permission_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `roles_permissions_permission_id_foreign` (`permission_id`),
  KEY `roles_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `roles_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`),
  CONSTRAINT `roles_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `security_alert_activities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `security_alert_activities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `security_alert_id` uuid NOT NULL,
  `account_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(32) NOT NULL,
  `note` text DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `security_alert_activities_account_id_foreign` (`account_id`),
  KEY `security_alert_activities_security_alert_id_created_at_index` (`security_alert_id`,`created_at`),
  CONSTRAINT `security_alert_activities_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `security_alert_activities_security_alert_id_foreign` FOREIGN KEY (`security_alert_id`) REFERENCES `security_alerts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `security_alerts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `security_alerts` (
  `id` uuid NOT NULL,
  `event_id` uuid NOT NULL,
  `type` varchar(100) NOT NULL,
  `detector` varchar(100) NOT NULL,
  `severity` varchar(16) NOT NULL,
  `occurred_at` datetime(6) NOT NULL,
  `player_uuid` varchar(36) DEFAULT NULL,
  `player_name` varchar(64) DEFAULT NULL,
  `title` varchar(160) NOT NULL,
  `description` text NOT NULL,
  `deduplication_key` varchar(191) NOT NULL,
  `active_deduplication_key` varchar(191) DEFAULT NULL,
  `evidence` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`evidence`)),
  `status` varchar(16) NOT NULL DEFAULT 'open',
  `assigned_to` bigint(20) unsigned DEFAULT NULL,
  `occurrence_count` int(10) unsigned NOT NULL DEFAULT 1,
  `first_seen_at` datetime(6) NOT NULL,
  `last_seen_at` datetime(6) NOT NULL,
  `closed_at` datetime(6) DEFAULT NULL,
  `closed_by` bigint(20) unsigned DEFAULT NULL,
  `resolution_reason` varchar(32) DEFAULT NULL,
  `created_at` timestamp(6) NULL DEFAULT NULL,
  `updated_at` timestamp(6) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `security_alerts_event_id_unique` (`event_id`),
  UNIQUE KEY `security_alerts_active_deduplication_key_unique` (`active_deduplication_key`),
  KEY `security_alerts_assigned_to_foreign` (`assigned_to`),
  KEY `security_alerts_closed_by_foreign` (`closed_by`),
  KEY `security_alerts_status_severity_index` (`status`,`severity`),
  KEY `security_alerts_severity_index` (`severity`),
  KEY `security_alerts_type_index` (`type`),
  KEY `security_alerts_deduplication_key_status_index` (`deduplication_key`,`status`),
  KEY `security_alerts_player_uuid_index` (`player_uuid`),
  CONSTRAINT `security_alerts_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `security_alerts_closed_by_foreign` FOREIGN KEY (`closed_by`) REFERENCES `accounts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `server_ban_states`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `server_ban_states` (
  `server_id` bigint(20) unsigned NOT NULL,
  `banned_uuid` uuid NOT NULL,
  `state_version` bigint(20) NOT NULL DEFAULT -1,
  `is_banned` tinyint(1) NOT NULL DEFAULT 0,
  `payload_hash` char(64) DEFAULT NULL,
  `response_body` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`server_id`,`banned_uuid`),
  CONSTRAINT `server_ban_states_server_id_foreign` FOREIGN KEY (`server_id`) REFERENCES `servers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `server_event_receipts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `server_event_receipts` (
  `server_id` bigint(20) unsigned NOT NULL,
  `event_type` varchar(100) NOT NULL,
  `event_id` uuid NOT NULL,
  `payload_hash` char(64) NOT NULL,
  `processing_payload` longtext DEFAULT NULL,
  `response_body` longtext DEFAULT NULL,
  `response_status` smallint(5) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  UNIQUE KEY `server_event_receipts_server_id_event_type_event_id_unique` (`server_id`,`event_type`,`event_id`),
  KEY `server_event_receipts_recovery_index` (`event_type`,`updated_at`),
  CONSTRAINT `server_event_receipts_server_id_foreign` FOREIGN KEY (`server_id`) REFERENCES `servers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `server_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `server_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `token` varchar(191) NOT NULL,
  `server_id` bigint(20) unsigned NOT NULL,
  `description` varchar(191) DEFAULT NULL,
  `allowed_ips` varchar(191) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `server_tokens_server_id_foreign` (`server_id`),
  KEY `server_tokens_token_index` (`token`),
  CONSTRAINT `server_tokens_server_id_foreign` FOREIGN KEY (`server_id`) REFERENCES `servers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `servers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `servers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `ip` varchar(191) NOT NULL,
  `ip_alias` varchar(191) DEFAULT NULL COMMENT 'An alternative address to connect to the server',
  `port` varchar(191) DEFAULT NULL,
  `web_port` varchar(191) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `stripe_products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stripe_products` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `price_id` varchar(191) NOT NULL,
  `product_id` varchar(191) NOT NULL,
  `donation_tier_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stripe_products_donation_tier_id_foreign` (`donation_tier_id`),
  CONSTRAINT `stripe_products_donation_tier_id_foreign` FOREIGN KEY (`donation_tier_id`) REFERENCES `donation_tiers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `subscription_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscription_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `subscription_id` bigint(20) unsigned NOT NULL,
  `stripe_id` varchar(191) NOT NULL,
  `stripe_product` varchar(191) NOT NULL,
  `stripe_price` varchar(191) NOT NULL,
  `quantity` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subscription_items_stripe_id_index` (`stripe_id`),
  KEY `subscription_items_subscription_id_stripe_price_index` (`subscription_id`,`stripe_price`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `subscriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscriptions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `account_account_id` bigint(20) unsigned NOT NULL,
  `type` varchar(191) NOT NULL,
  `stripe_id` varchar(191) NOT NULL,
  `stripe_status` varchar(191) NOT NULL,
  `stripe_price` varchar(191) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `trial_ends_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subscriptions_account_account_id_stripe_status_index` (`account_account_id`,`stripe_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `telescope_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `telescope_entries` (
  `sequence` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` uuid NOT NULL,
  `batch_id` uuid NOT NULL,
  `family_hash` varchar(191) DEFAULT NULL,
  `should_display_on_index` tinyint(1) NOT NULL DEFAULT 1,
  `type` varchar(20) NOT NULL,
  `content` longtext NOT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`sequence`),
  UNIQUE KEY `telescope_entries_uuid_unique` (`uuid`),
  KEY `telescope_entries_batch_id_index` (`batch_id`),
  KEY `telescope_entries_family_hash_index` (`family_hash`),
  KEY `telescope_entries_created_at_index` (`created_at`),
  KEY `telescope_entries_type_should_display_on_index_index` (`type`,`should_display_on_index`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `telescope_entries_tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `telescope_entries_tags` (
  `entry_uuid` uuid NOT NULL,
  `tag` varchar(191) NOT NULL,
  PRIMARY KEY (`entry_uuid`,`tag`),
  KEY `telescope_entries_tags_tag_index` (`tag`),
  CONSTRAINT `telescope_entries_tags_entry_uuid_foreign` FOREIGN KEY (`entry_uuid`) REFERENCES `telescope_entries` (`uuid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `telescope_monitoring`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `telescope_monitoring` (
  `tag` varchar(191) NOT NULL,
  PRIMARY KEY (`tag`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

/*M!999999\- enable the sandbox mode */ 
SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (1,'2017_09_15_131358_create_users',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (2,'2017_09_15_154714_create_servers',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (3,'2017_09_17_142032_create_bans',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (4,'2017_10_03_124225_create_donations',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (5,'2017_10_14_134236_create_jobs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (6,'2018_03_21_102044_create_user_register_emails',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (7,'2018_03_22_153113_create_account_oauth',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (8,'2018_03_27_142354_create_password_resets_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (9,'2018_04_20_141003_alter_donations',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (10,'2018_06_30_090859_create_email_change',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (11,'2018_07_09_032541_alter_account_links_add_email',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (12,'2018_08_17_173709_create_payments',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (13,'2018_08_22_153055_create_player_warnings',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (14,'2018_08_23_141229_delete_server_tokens',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (15,'2018_09_02_034512_allow_null_ban_staff',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (16,'2018_09_09_032458_create_groups',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (17,'2019_05_26_081858_create_minecraft_auth_codes',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (18,'2019_07_27_183009_add_username_to_accounts',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (19,'2019_07_28_125054_add_username_to_unactivated_accounts',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (20,'2019_08_27_121924_combine_accounts_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (21,'2019_09_04_153202_add_discourse_group_column',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (22,'2019_10_06_045949_create_donation_perks',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (23,'2019_10_14_122946_create_stripe_sessions',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (24,'2019_12_14_000001_create_personal_access_tokens_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (25,'2020_03_22_113534_add_panel_access_column_to_groups',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (26,'2020_12_23_210328_delete_players_minecraft_playtime',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (27,'2020_12_23_210456_rename_players_minecraft_last_seen_at',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (28,'2020_12_23_210633_make_nullable_players_minecraft_last_synced_at',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (29,'2020_12_24_163432_add_2fa_fields_to_accounts',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (30,'2021_07_28_132343_add_minecraft_group_names',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (31,'2021_07_31_134903_create_donation_tiers',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (32,'2021_07_31_134904_migrate_lifetime_donors',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (33,'2021_08_02_180000_create_customer_columns',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (34,'2021_08_02_180001_create_subscriptions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (35,'2021_08_02_180002_create_subscription_items_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (36,'2021_08_04_163409_create_account_payments',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (37,'2021_08_20_130638_create_minecraft_loot_boxes',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (38,'2022_04_11_103651_remove_loot_boxes',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (39,'2022_04_12_145615_add_account_balance',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (40,'2022_04_12_152853_add_balance_transactions',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (41,'2022_04_19_120626_add_last_balance_date',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (42,'2022_04_20_060549_create_product_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (43,'2022_05_09_132856_create_pages',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (44,'2022_05_13_170120_remove_server_status_players',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (45,'2022_05_15_134438_create_rank_applications',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (46,'2022_05_16_154731_add_builder_group_col',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (47,'2022_05_22_154628_create_ban_appeals_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (48,'2022_05_28_164701_create_server_tokens',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (49,'2022_06_02_163732_delete_account_links_and_ban_logs',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (50,'2022_06_03_132514_create_group_scopes',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (51,'2022_06_05_153600_create_activity_log_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (52,'2022_06_05_153601_add_event_column_to_activity_log_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (53,'2022_06_05_153602_add_batch_uuid_column_to_activity_log_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (54,'2022_06_14_143430_add_player_last_seen_col',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (55,'2022_06_19_140057_remove_game_account_type',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (56,'2022_08_08_125414_add_badges',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (57,'2022_08_13_090330_rename_decider_account_to_decider_player',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (58,'2022_08_15_151557_add_warp_showcase',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (59,'2022_08_29_053247_cascade_account_deletion',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (60,'2022_09_06_031358_create_failed_jobs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (61,'2022_09_09_044922_add_unban_cols_to_ban_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (62,'2022_09_09_045726_move_unbans_to_bans_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (63,'2022_09_10_044245_drop_server_keys',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (64,'2022_09_12_034018_change_warnings_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (65,'2022_09_15_070606_create_ip_ban_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (66,'2022_09_19_052638_rename_staff_player_id',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (67,'2024_08_18_155246_delete_pages',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (68,'2024_08_19_113119_delete_server_categories',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (69,'2024_09_03_133144_account_activation_tokens',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (70,'2024_09_04_151106_add_password_reset_expiry',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (71,'2024_09_07_101052_update_email_change',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (72,'2024_09_15_120334_add_badge_visibility',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (73,'2024_10_02_100137_create_minecraft_registration',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (74,'2024_10_07_100758_remove_alias_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (75,'2024_10_07_144916_remove_default_group_members',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (76,'2024_10_18_100146_add_server_query_port',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (77,'2024_10_25_083122_create_minecraft_config',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (78,'2024_10_28_110159_create_warps',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (79,'2024_10_30_110257_add_minecraft_group_cols',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (80,'2024_11_05_121011_create_minecraft_builds',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (81,'2024_12_14_073634_cleanup_groups',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (82,'2024_12_15_154529_remove-showcase-warps',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (83,'2025_01_12_011949_cleanup_tables',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (84,'2025_02_14_080225_add_ban_info_field',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (85,'2025_02_14_082212_add_server_token_ip_whitelist',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (86,'2025_02_16_061406_add_nicknames',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (87,'2025_02_16_074758_create_homes',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (88,'2025_02_24_100509_create_player_ips',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (89,'2025_02_24_122626_update_payment_currency',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (90,'2025_02_28_103847_update_account_terms',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (91,'2025_03_12_093654_create_pulse_tables',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (92,'2025_03_12_100227_create_telescope_entries_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (93,'2025_04_06_065852_update_ban_appeals',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (94,'2025_05_12_121142_add_group_homes',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (95,'2025_12_12_094331_null_ban_appeal_ban',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (96,'2025_12_22_065719_player_connect_timestamp',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (97,'2025_12_25_075259_build_app_last_notify',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (98,'2025_12_27_013403_add_player_meta',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (99,'2026_02_13_053946_create_player_op',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (100,'2026_02_15_033046_rename_groups',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (101,'2026_02_15_045210_role_web_permissions',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (102,'2026_02_28_091835_remove_pulse',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (103,'2026_03_01_044634_rename-ids',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (104,'2026_03_01_061113_add_ip_frequency',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (105,'2026_03_05_002116_create_command_audit',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (106,'2026_11_14_091103_add_game_state_to_players_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (107,'2026_11_15_122710_create_player_mails_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (108,'2026_11_15_122711_create_player_mail_recipients_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (109,'2026_11_15_122712_create_player_mail_broadcasts_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (110,'2026_11_16_133131_create_audits_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (111,'2026_11_16_233819_drop_activity_log_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (112,'2026_11_18_231823_convert_application_and_ban_appeal_statuses_to_string_enums',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (113,'2026_11_20_013206_widen_legacy_primary_keys_to_bigint',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (114,'2026_11_20_040727_create_discord_integration_tables',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (115,'2026_11_21_030903_create_oauth_auth_codes_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (116,'2026_11_21_030904_create_oauth_access_tokens_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (117,'2026_11_21_030905_create_oauth_refresh_tokens_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (118,'2026_11_21_030906_create_oauth_clients_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (119,'2026_11_21_030907_create_oauth_device_codes_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (120,'2026_11_23_011149_create_background_job_runs_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (121,'2026_11_24_081501_create_player_reports_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (122,'2026_11_25_040911_create_minecraft_votes_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (123,'2026_11_25_075334_add_combat_stats_to_players_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (124,'2026_11_25_075335_create_minecraft_player_kills_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (125,'2026_11_25_075336_create_minecraft_player_nickname_changes_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (126,'2026_11_25_075337_create_minecraft_player_world_times_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (127,'2026_11_26_013049_add_failed_job_uuid_to_background_job_runs_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (128,'2026_11_27_131500_make_player_kill_weapons_optional_and_add_event_ids',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (129,'2026_11_29_200800_make_minecraft_player_nickname_changes_nullable',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (130,'2026_11_30_114931_add_player_session_latest_order_index',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (131,'2026_12_01_051934_create_command_executions_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (132,'2026_12_01_082241_convert_command_execution_player_uuid_to_player_id',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (133,'2026_12_01_164000_add_coordinates_to_command_executions_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (134,'2026_12_01_220000_create_server_event_receipts_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (135,'2026_12_02_000000_add_processing_payload_to_server_event_receipts',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (136,'2026_12_02_010000_create_server_ban_states_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (137,'2026_12_02_170523_create_security_alerts_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (138,'2026_12_02_170524_create_security_alert_activities_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (139,'2026_12_03_000000_add_connection_flagged_to_players_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (140,'2026_12_08_184400_create_item_content_audits_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (141,'2026_12_08_184500_normalize_item_content_audits_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (142,'2026_12_08_190000_add_item_content_moderation_outbox_and_fields',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (143,'2026_12_08_200000_add_dispatched_at_to_item_content_moderation_outbox',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (144,'2026_12_08_210000_add_attempt_token_to_item_content_moderation_outbox',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (145,'2026_12_10_120125_split_item_content_moderation_outbox_dispatch_states',2);
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
