<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Domains that were renamed together with the tables. Job history stores the class names of jobs.
     */
    private const array RENAMED_DOMAINS = [
        'BanAppeals' => 'MinecraftBanAppeals',
        'Bans' => 'MinecraftBans',
        'BuilderRankApplications' => 'MinecraftBuilderRankApplications',
        'Commands' => 'MinecraftCommands',
        'Homes' => 'MinecraftHomes',
        'ItemContentModeration' => 'MinecraftItemContentModeration',
        'Pim' => 'MinecraftPim',
        'PlayerMail' => 'MinecraftPlayerMail',
        'PlayerReports' => 'MinecraftPlayerReports',
        'Players' => 'MinecraftPlayers',
        'ServerEvents' => 'MinecraftServerEvents',
    ];

    /**
     * Prefixes every Minecraft table with minecraft_, and names the account pivot tables after what they hold.
     *
     * Foreign keys follow a renamed table. Indexes and constraints keep their old names, because some prefixed names
     * would be longer than the 64 characters that MariaDB allows. Pass their names explicitly to drop them later.
     */
    public function up(): void
    {
        Schema::rename('audit_commands', 'minecraft_command_audits');
        Schema::rename('badges_pivot', 'account_badges');
        Schema::rename('ban_appeals', 'minecraft_ban_appeals');
        Schema::rename('builder_rank_applications', 'minecraft_builder_rank_applications');
        Schema::rename('command_executions', 'minecraft_command_executions');
        Schema::rename('game_ip_bans', 'minecraft_ip_bans');
        Schema::rename('game_player_bans', 'minecraft_player_bans');
        Schema::rename('item_content_audits', 'minecraft_item_content_audits');
        Schema::rename('item_content_moderation_outbox', 'minecraft_item_content_moderation_outbox');
        Schema::rename('item_content_versions', 'minecraft_item_content_versions');
        Schema::rename('player_mail_broadcasts', 'minecraft_player_mail_broadcasts');
        Schema::rename('player_mail_recipients', 'minecraft_player_mail_recipients');
        Schema::rename('player_mails', 'minecraft_player_mails');
        Schema::rename('player_op_elevations', 'minecraft_player_op_elevations');
        Schema::rename('player_report_assignments', 'minecraft_player_report_assignments');
        Schema::rename('player_report_attachments', 'minecraft_player_report_attachments');
        Schema::rename('player_reports', 'minecraft_player_reports');
        Schema::rename('player_warnings', 'minecraft_player_warnings');
        Schema::rename('players', 'minecraft_players');
        Schema::rename('roles_accounts', 'account_roles');
        Schema::rename('server_ban_states', 'minecraft_server_ban_states');
        Schema::rename('server_tokens', 'minecraft_server_tokens');
        Schema::rename('servers', 'minecraft_servers');

        foreach (self::RENAMED_DOMAINS as $oldDomain => $newDomain) {
            $this->renameDomainInJobHistory($oldDomain, $newDomain);
        }
    }

    public function down(): void
    {
        foreach (self::RENAMED_DOMAINS as $oldDomain => $newDomain) {
            $this->renameDomainInJobHistory($newDomain, $oldDomain);
        }

        Schema::rename('minecraft_servers', 'servers');
        Schema::rename('minecraft_server_tokens', 'server_tokens');
        Schema::rename('minecraft_server_ban_states', 'server_ban_states');
        Schema::rename('account_roles', 'roles_accounts');
        Schema::rename('minecraft_players', 'players');
        Schema::rename('minecraft_player_warnings', 'player_warnings');
        Schema::rename('minecraft_player_reports', 'player_reports');
        Schema::rename('minecraft_player_report_attachments', 'player_report_attachments');
        Schema::rename('minecraft_player_report_assignments', 'player_report_assignments');
        Schema::rename('minecraft_player_op_elevations', 'player_op_elevations');
        Schema::rename('minecraft_player_mails', 'player_mails');
        Schema::rename('minecraft_player_mail_recipients', 'player_mail_recipients');
        Schema::rename('minecraft_player_mail_broadcasts', 'player_mail_broadcasts');
        Schema::rename('minecraft_item_content_versions', 'item_content_versions');
        Schema::rename('minecraft_item_content_moderation_outbox', 'item_content_moderation_outbox');
        Schema::rename('minecraft_item_content_audits', 'item_content_audits');
        Schema::rename('minecraft_player_bans', 'game_player_bans');
        Schema::rename('minecraft_ip_bans', 'game_ip_bans');
        Schema::rename('minecraft_command_executions', 'command_executions');
        Schema::rename('minecraft_builder_rank_applications', 'builder_rank_applications');
        Schema::rename('minecraft_ban_appeals', 'ban_appeals');
        Schema::rename('account_badges', 'badges_pivot');
        Schema::rename('minecraft_command_audits', 'audit_commands');
    }

    private function renameDomainInJobHistory(string $from, string $to): void
    {
        $oldPrefix = "App\\Domains\\{$from}\\";
        $newPrefix = "App\\Domains\\{$to}\\";

        foreach (['job_name', 'exception_class'] as $column) {
            DB::update(
                "UPDATE background_job_runs SET {$column} = CONCAT(?, SUBSTRING({$column}, ?)) WHERE LEFT({$column}, ?) = ?",
                [$newPrefix, strlen($oldPrefix) + 1, strlen($oldPrefix), $oldPrefix],
            );
        }
    }
};
