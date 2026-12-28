declare namespace App {
    export namespace Core {
        export namespace Data {
            export type JobQueue =
                | "critical"
                | "interactive"
                | "default"
                | "bulk"
                | "maintenance"
                | "long-running";
            export type NotificationChannel = "mail" | "discord";
        }
        export namespace Domains {
            export namespace Auditing {
                export namespace Changes {
                    export namespace ArrayDiff {
                        export type ArrayWrapState =
                            "added" | "kept" | "removed";
                    }
                }
            }
            export namespace Environment {
                export type EnvironmentLevel =
                    "production" | "staging" | "testing" | "local";
            }
            export namespace Payment {
                export namespace Data {
                    export type PaymentReversalReason = "refunded" | "disputed";
                    export type ProductKind = "donation" | "currency";
                }
            }
        }
    }
    export namespace Domains {
        export namespace AccountDeletion {
            export namespace Data {
                export type DeletionRiskLevel = "low" | "high";
            }
        }
        export namespace BackgroundJobs {
            export namespace Data {
                export type BackgroundJobRange = "1h" | "24h" | "7d" | "30d";
                export type BackgroundJobRunStatus =
                    "queued" | "running" | "succeeded" | "failed";
                export type ScheduledTaskRunStatus =
                    "running" | "succeeded" | "failed";
            }
        }
        export namespace Cosmetics {
            export namespace Data {
                export type CosmeticParticle =
                    | "cherry_leaves"
                    | "cloud"
                    | "copper_fire_flame"
                    | "dust"
                    | "electric_spark"
                    | "enchant"
                    | "enchanted_hit"
                    | "end_rod"
                    | "firework"
                    | "glow"
                    | "happy_villager"
                    | "heart"
                    | "nautilus"
                    | "note"
                    | "pale_oak_leaves"
                    | "poof"
                    | "portal"
                    | "reverse_portal"
                    | "scrape"
                    | "small_flame"
                    | "snowflake"
                    | "soul"
                    | "soul_fire_flame"
                    | "totem_of_undying"
                    | "wax_on"
                    | "witch";
                export type CosmeticSettingKind =
                    | "text"
                    | "color"
                    | "colors"
                    | "integer"
                    | "number"
                    | "choice"
                    | "resource"
                    | "particle";
                export type CosmeticSlot =
                    | "name_color"
                    | "tab_name"
                    | "chat_icon"
                    | "chat_icon_color"
                    | "join_message"
                    | "leave_message"
                    | "trail"
                    | "flight_trail"
                    | "elytra_trail"
                    | "arrow"
                    | "aura"
                    | "teleport"
                    | "hat"
                    | "pet";
                export type CosmeticStatus =
                    "draft" | "changed" | "published" | "retired";
            }
        }
        export namespace Currency {
            export namespace Data {
                export type CurrencySource =
                    | "staff"
                    | "payment"
                    | "payment_reversal"
                    | "purchase"
                    | "purchase_refund";
            }
        }
        export namespace Leaderboards {
            export namespace Data {
                export type LeaderboardPeriod = "all" | "year" | "30d" | "7d";
                export type LeaderboardStat =
                    | "playtime"
                    | "blocks_placed"
                    | "blocks_destroyed"
                    | "blocks_travelled";
            }
        }
        export namespace Milestones {
            export namespace Data {
                export type MilestoneType =
                    "account_age" | "play_time" | "blocks_placed";
            }
        }
        export namespace MinecraftBanAppeals {
            export namespace Data {
                export type BanAppealStatus =
                    | "pending"
                    | "accepted_unban"
                    | "accepted_tempban"
                    | "denied";
            }
        }
        export namespace MinecraftBans {
            export namespace Data {
                export type PlayerBanEventStatus = "applied" | "stale";
                export type UnbanType = "expired" | "manual" | "appealed";
            }
        }
        export namespace MinecraftBuilderRankApplications {
            export namespace Data {
                export type ApplicationStatus =
                    "pending" | "approved" | "denied";
                export type BuilderRank = 0 | 1 | 2 | 3;
            }
        }
        export namespace MinecraftCommands {
            export namespace Data {
                export type CommandActorType =
                    "player" | "console" | "command_block" | "rcon" | "unknown";
                export type CommandExecutionOutcome =
                    "success" | "failure" | "unknown";
            }
        }
        export namespace MinecraftEventBus {
            export namespace Data {
                export type GameIPBanApiData = {
                    id: number;
                    banner_player_id: number;
                    ip_address: string;
                    reason: string;
                    created_at: string | null;
                    updated_at: string | null;
                    unbanned_at: string | null;
                    unbanner_player_id: number | null;
                    unban_type: string | null;
                };
                export type MinecraftConfigApiData = {
                    id: number | null;
                    config: {
                        localization?: {
                            time_zone?: string;
                            locale?: string;
                        };
                        chat?: {
                            badge_icon?: string;
                            staff_channel?: string;
                        };
                        warps?: {
                            items_per_page?: number;
                        };
                        integrations?: {
                            dynmap_warp_icon_name?: string;
                            dynmap_spawn_icon_name?: string;
                        };
                        announcements?: {
                            interval_in_mins?: number;
                            messages?: string[];
                        };
                        messages?: {
                            join?: string;
                            leave?: string;
                            first_time_join?: string;
                            welcome?: string;
                        };
                        motd?: string;
                        tab?: {
                            header?: string[];
                            footer?: string[];
                            player?: string;
                            player_column_length?: number;
                        };
                        server_links?: {
                            website?: string;
                            custom?: Record<string, string>;
                        };
                        hub?: {
                            world_id: string;
                            x: number;
                            y: number;
                            z: number;
                            yaw: number;
                            pitch: number;
                        } | null;
                        emojis?: Record<string, string>;
                        manage_base_url?: string;
                        stat_collection_interval_seconds?: number;
                        watchdog?: {
                            item_integrity?: {
                                invalid_potion_base_type?: {
                                    enabled?: boolean;
                                    severity?: string;
                                };
                                invalid_potion_effect?: {
                                    enabled?: boolean;
                                    severity?: string;
                                };
                                invalid_potion_material?: {
                                    enabled?: boolean;
                                    severity?: string;
                                };
                                invalid_material?: {
                                    enabled?: boolean;
                                    severity?: string;
                                };
                                invalid_durability?: {
                                    enabled?: boolean;
                                    severity?: string;
                                };
                                invalid_attribute_modifier?: {
                                    enabled?: boolean;
                                    severity?: string;
                                };
                                stack_size_out_of_range?: {
                                    enabled?: boolean;
                                    severity?: string;
                                };
                                enchantment_level_out_of_range?: {
                                    enabled?: boolean;
                                    severity?: string;
                                };
                                excessive_potion_effect?: {
                                    enabled?: boolean;
                                    severity?: string;
                                    max_amplifier?: number;
                                    max_duration_ticks?: number;
                                    max_custom_effects?: number;
                                    max_total_effects?: number | null;
                                };
                                incompatible_potion_effects?: {
                                    enabled?: boolean;
                                    severity?: string;
                                    forbidden_pairs?: {
                                        first?: string | null;
                                        second?: string | null;
                                    }[];
                                };
                            };
                        };
                    } | null;
                    version: number | null;
                    created_at: string | null;
                    updated_at: string | null;
                    deleted_at: string | null;
                };
                export type MinecraftPlayerApiData = {
                    id: number;
                    uuid: string;
                    alias: string | null;
                    nickname: string | null;
                    muted: number;
                    walk_speed: number;
                    fly_speed: number;
                    blocks_travelled: number;
                    blocks_destroyed: number;
                    blocks_placed: number;
                    play_time: number;
                    afk_time: number;
                    sessions: number;
                    account_id: number | null;
                    last_seen_at: string | null;
                    last_connected_at: string | null;
                    created_at: string | null;
                    updated_at: string | null;
                    teleport_mode: App.Domains.MinecraftPlayers.Data.TeleportMode;
                    move_mode: App.Domains.MinecraftPlayers.Data.MoveMode;
                    last_location_world_uuid: string | null;
                    last_location_x: number | null;
                    last_location_y: number | null;
                    last_location_z: number | null;
                    last_location_pitch: number | null;
                    last_location_yaw: number | null;
                    deaths: number;
                    mob_kills: number;
                    player_kills: number;
                    connection_flagged: boolean;
                };
                export type MinecraftPlayerBanData = {
                    id: number;
                    banned_player_id: number;
                    banned_alias_at_time: string;
                    banner_player_id: number | null;
                    reason: string | null;
                    additional_info: string | null;
                    expires_at: string | null;
                    created_at: string | null;
                    updated_at: string | null;
                    unbanned_at: string | null;
                    unbanner_player_id: number | null;
                    unban_type: string | null;
                };
                export type ServerEventType =
                    | "player_changed"
                    | "config_changed"
                    | "cosmetics_changed"
                    | "mail_received";
                export type ServerMailEventData = {
                    player_uuids: string[];
                    category: App.Domains.MinecraftPlayerMail.Data.MailCategory;
                    sender: string;
                };
            }
        }
        export namespace MinecraftItemContentModeration {
            export namespace Data {
                export type ItemContentScanStatus =
                    "pending" | "clean" | "flagged" | "failed";
                export type ItemContentType =
                    "sign" | "book" | "item_rename" | "mail";
            }
        }
        export namespace MinecraftPlayerMail {
            export namespace Data {
                export type MailCategory = "direct" | "announcement" | "system";
                export type PlayerMailBroadcastStatus =
                    "queued" | "processing" | "completed" | "failed";
            }
        }
        export namespace MinecraftPlayerReports {
            export namespace Data {
                export type PlayerReportStatus = "open" | "completed";
                export type PlayerReportVisibility =
                    "standard" | "administrators";
            }
        }
        export namespace MinecraftPlayers {
            export namespace Data {
                export type MoveMode = "walk" | "fly";
                export type TeleportMode = "off" | "request" | "auto";
            }
        }
        export namespace Perks {
            export namespace Data {
                export type PerkGrantSource = "purchase" | "staff";
                export type PerkStacking = "extend" | "stack";
            }
        }
        export namespace Permissions {
            export type WebAnalyzePermission = "web.analyze.view";
            export type WebManagePermission =
                | "web.manage.roles.view"
                | "web.manage.roles.edit"
                | "web.manage.roles.assign"
                | "web.manage.permissions.view"
                | "web.manage.permissions.assign"
                | "web.manage.accounts.view"
                | "web.manage.accounts.edit"
                | "web.manage.accounts.delete"
                | "web.manage.accounts.view_email"
                | "web.manage.accounts.view_deletion_archive"
                | "web.manage.uuid_bans.view"
                | "web.manage.uuid_bans.edit"
                | "web.manage.ip_bans.view"
                | "web.manage.ip_bans.edit"
                | "web.manage.warnings.view"
                | "web.manage.warnings.edit"
                | "web.manage.players.view"
                | "web.manage.players.edit"
                | "web.manage.players.view_ips"
                | "web.manage.badges.view"
                | "web.manage.badges.edit"
                | "web.manage.trophies.view"
                | "web.manage.trophies.edit"
                | "web.manage.milestones.view"
                | "web.manage.milestones.edit"
                | "web.manage.events.view"
                | "web.manage.events.edit"
                | "web.manage.warps.view"
                | "web.manage.warps.edit"
                | "web.manage.worlds.view"
                | "web.manage.worlds.edit"
                | "web.manage.homes.view"
                | "web.manage.homes.edit"
                | "web.manage.servers.view"
                | "web.manage.servers.edit"
                | "web.manage.server_tokens.view"
                | "web.manage.server_tokens.edit"
                | "web.manage.remote_config.edit"
                | "web.manage.donations.view"
                | "web.manage.donations.edit"
                | "web.manage.shop.view"
                | "web.manage.shop.edit"
                | "web.manage.player_mail.send";
            export type WebReviewPermission =
                | "web.review.ban_appeals.view"
                | "web.review.ban_appeals.decide"
                | "web.review.build_rank_apps.view"
                | "web.review.build_rank_apps.decide"
                | "web.review.player_reports.view"
                | "web.review.player_reports.update"
                | "web.review.security_alerts.view"
                | "web.review.security_alerts.update"
                | "web.review.staff_apps.view"
                | "web.review.staff_apps.decide";
        }
        export namespace ReviewDiscussions {
            export namespace Data {
                export type ReviewDiscussionStatus =
                    "creating" | "active" | "archived" | "deleted" | "failed";
            }
        }
        export namespace SecurityAlerts {
            export namespace Data {
                export type SecurityAlertResolutionReason =
                    | "confirmed_violation"
                    | "false_positive"
                    | "handled_resolved"
                    | "other";
                export type SecurityAlertSeverity =
                    "low" | "medium" | "high" | "critical";
                export type SecurityAlertStatus =
                    "open" | "investigating" | "closed";
            }
        }
        export namespace Shop {
            export namespace Data {
                export type ItemAvailability =
                    | "available"
                    | "already_owned"
                    | "limit_reached"
                    | "price_changed";
            }
        }
        export namespace Social {
            export namespace Data {
                export type FriendRequestOutcome = "sent" | "accepted";
            }
        }
        export namespace StaffApplications {
            export namespace Data {
                export type PcbService = "minecraft" | "website" | "discord";
                export type StaffApplicationStatus =
                    "pending" | "approved" | "denied";
                export type StaffTeam = "technical" | "events" | "marketing";
            }
        }
    }
    export namespace Http {
        export namespace Data {
            export namespace Admin {
                export type AdminAccountSummaryData = {
                    name: string;
                    avatarUuid: string | null;
                };
                export type AdminSharedPagePropsData = {
                    signed_in_account?: App.Http.Data.Admin.AdminAccountSummaryData | null;
                    success?: string | null;
                    pending_appeals?: number | null;
                    pending_build_rank_apps?: number | null;
                    pending_player_reports?: number | null;
                    pending_security_alerts?: number | null;
                    pending_staff_apps?: number | null;
                    is_admin: boolean;
                    permissions: string[] | null;
                };
                export namespace Analyze {
                    export type AdminCommandUsageDashboardData = {
                        summary: {
                            current: {
                                executions: number;
                                commands: number;
                            };
                            previous: {
                                executions: number;
                                commands: number;
                            } | null;
                        };
                        interval: "hour" | "day" | "week";
                        timeline: {
                            start: string;
                            executions: number;
                        }[];
                        actorTypes: {
                            actorType: string;
                            executions: number;
                        }[];
                    };
                    export type AdminCommandUsageFiltersData = {
                        from: string;
                        to: string;
                        command: string;
                        input: string;
                        player: string;
                        actor_type: string;
                        outcome: string;
                        op: string;
                    };
                    export type AdminCommandUsageRowData = {
                        command: string;
                        executions: number;
                        players: number;
                        opExecutions: number;
                        failures: number;
                        lastUsedAt: string;
                    };
                    export type AdminMonetizationPageData = {
                        filters: {
                            from: string;
                            to: string;
                        };
                        current: {
                            amountKept: number;
                            amountReturned: number;
                            payers: number;
                            amountPerPayer: number | null;
                            players: number;
                            payingPlayers: number;
                            regulars: number;
                            payingRegulars: number;
                        };
                        previous: {
                            amountKept: number;
                            amountReturned: number;
                            payers: number;
                            amountPerPayer: number | null;
                            players: number;
                            payingPlayers: number;
                            regulars: number;
                            payingRegulars: number;
                        };
                        interval: "day" | "week";
                        timeline: {
                            start: string;
                            donations: number;
                            currency: number;
                            newPayers: number;
                            returningPayers: number;
                        }[];
                        regulars: {
                            paidInRange: number;
                            paidBefore: number;
                            neverPaid: number;
                            notLinked: number;
                        };
                        playFrequency: {
                            minDays: number;
                            maxDays: number | null;
                            players: number;
                            donated: number;
                            boughtCurrency: number;
                            paid: number;
                            everPaid: number;
                        }[];
                        amounts: {
                            from: number;
                            to: number | null;
                            payers: number;
                        }[];
                        anonymousPayments: number;
                    };
                    export type AdminNewPlayerFunnelPageData = {
                        filters: {
                            from: string;
                            to: string;
                        };
                        steps: Array<{
                            step:
                                | "joined"
                                | "linked_account"
                                | "returned"
                                | "applied_for_builder_rank";
                            reached: number;
                            players: number;
                        }>;
                    };
                    export type AdminPlacePopularityPageData = {
                        filters: {
                            from: string;
                            to: string;
                        };
                        worlds: {
                            totalPlayers: number;
                            worlds: {
                                uuid: string;
                                name: string | null;
                                players: number;
                            }[];
                        };
                        routes: {
                            from: {
                                uuid: string;
                                name: string | null;
                            };
                            to: {
                                uuid: string;
                                name: string | null;
                            };
                            teleports: number;
                            players: number;
                        }[];
                        warps: {
                            popular: {
                                name: string;
                                uses: number;
                                players: number;
                            }[];
                            unused: string[];
                            unknownUses: number;
                        };
                    };
                    export type AdminPlayerRetentionPageData = {
                        filters: {
                            from: string;
                            to: string;
                        };
                        current: {
                            dailyActive: number;
                            weeklyActive: number;
                            monthlyActive: number;
                            newPlayers: number;
                            returningPlayers: number;
                            medianSessionSeconds: number | null;
                        };
                        previous: {
                            dailyActive: number;
                            weeklyActive: number;
                            monthlyActive: number;
                            newPlayers: number;
                            returningPlayers: number;
                            medianSessionSeconds: number | null;
                        };
                        interval: "day" | "week";
                        timeline: {
                            start: string;
                            newPlayers: number;
                            returningPlayers: number;
                        }[];
                        accounts: {
                            linked: number;
                            notLinked: number;
                        };
                        cohorts: {
                            week: string;
                            players: number;
                            day1: number | null;
                            day7: number | null;
                            day30: number | null;
                        }[];
                        retentionFunnel: {
                            players: number;
                            day1: number;
                            day7: number;
                            day30: number;
                        };
                        lapsedRegulars: {
                            total: number;
                            players: {
                                id: number;
                                name: string | null;
                                uuid: string;
                                daysPlayed: number;
                                lastPlayedAt: string;
                            }[];
                        };
                    };
                    export type AdminServerAnalyticsPageData = {
                        filters: {
                            from: string;
                            to: string;
                        };
                        interval: "hour" | "day" | "week";
                        peak: number;
                        average: number;
                        timeline: {
                            start: string;
                            players: number;
                        }[];
                        busyHours: (number | null)[][];
                        worldPlayTime: {
                            totalSeconds: number;
                            otherSeconds: number;
                            worlds: {
                                uuid: string;
                                name: string | null;
                                seconds: number;
                            }[];
                        };
                        gameModePlayTime: {
                            survivalSeconds: number;
                            creativeSeconds: number;
                        };
                    };
                }
                export namespace Auditing {
                    export namespace Activity {
                        export type AdminAuditArrayEntryData = {
                            state: string;
                            text: string;
                        };
                        export type AdminAuditChangeData = {
                            attribute: string;
                            description: string;
                            oldValue: App.Http.Data.Admin.Auditing.Activity.AdminAuditValueData;
                            newValue: App.Http.Data.Admin.Auditing.Activity.AdminAuditValueData;
                            oldEntries:
                                | App.Http.Data.Admin.Auditing.Activity.AdminAuditArrayEntryData[]
                                | null;
                            newEntries:
                                | App.Http.Data.Admin.Auditing.Activity.AdminAuditArrayEntryData[]
                                | null;
                        };
                        export type AdminAuditDetailData = {
                            id: number;
                            actor: string;
                            subject: App.Http.Data.Admin.Auditing.Activity.AdminAuditValueData;
                            event: string;
                            createdAt: string;
                            changes: App.Http.Data.Admin.Auditing.Activity.AdminAuditChangeData[];
                        };
                        export type AdminAuditListEntryData = {
                            id: number;
                            actor: string;
                            action: string;
                            event: string;
                            subject: string;
                            createdAt: string;
                            showUrl: string;
                        };
                        export type AdminAuditListPageData = {
                            sort: string | null;
                            direction: "asc" | "desc" | null;
                            audits: AdminPaginator<App.Http.Data.Admin.Auditing.Activity.AdminAuditListEntryData>;
                            auditableTypes: App.Http.Data.Admin.Auditing.Activity.AdminAuditTypeData[];
                            auditEvents: string[];
                            filters: {
                                auditable_type: string;
                                audit_event: string;
                            };
                            indexUrl: string;
                        };
                        export type AdminAuditPageData = {
                            audit: App.Http.Data.Admin.Auditing.Activity.AdminAuditDetailData;
                            indexUrl: string;
                        };
                        export type AdminAuditTypeData = {
                            value: string;
                            label: string;
                        };
                        export type AdminAuditValueData = {
                            text: string;
                            href: string | null;
                            kind: string;
                        };
                    }
                    export namespace BackgroundJobs {
                        export type AdminBackgroundJobDashboardData = {
                            generatedAt: string;
                            health: App.Http.Data.Admin.Auditing.BackgroundJobs.AdminBackgroundJobHealthData;
                            summary: {
                                current: {
                                    processed: number;
                                    failed: number;
                                    failureRate: number | null;
                                    p95DurationMs: number | null;
                                    p95WaitMs: number | null;
                                };
                                previous: {
                                    processed: number;
                                    failed: number;
                                    failureRate: number | null;
                                    p95DurationMs: number | null;
                                    p95WaitMs: number | null;
                                };
                            };
                            buckets: {
                                timestamp: string;
                                succeeded: number;
                                failed: number;
                            }[];
                            queueBuckets: {
                                queue: string;
                                buckets: {
                                    succeeded: number;
                                    failed: number;
                                }[];
                            }[];
                            queues: {
                                queue: string;
                                label: string;
                                processed: number;
                                failed: number;
                                failureRate: number | null;
                                waiting: number | null;
                                delayed: number | null;
                                running: number | null;
                                oldestWaitingAt: string | null;
                            }[];
                            recentFailures: {
                                id: string;
                                job_name: string;
                                exception_class: string | null;
                                queue_label: string;
                                failed_at: string | null;
                            }[];
                            driver: string;
                            liveSizesAvailable: boolean;
                        };
                        export type AdminBackgroundJobHealthData = {
                            status: "healthy" | "warning" | "critical";
                            issues: App.Http.Data.Admin.Auditing.BackgroundJobs.AdminBackgroundJobHealthIssueData[];
                            waiting: number | null;
                            running: number | null;
                        };
                        export type AdminBackgroundJobHealthIssueData = {
                            severity: "warning" | "critical";
                            message: string;
                            page: "runs" | "scheduled-tasks" | null;
                            filters: Record<string, string>;
                        };
                        export type AdminBackgroundJobOverviewPageData = {
                            range: App.Domains.BackgroundJobs.Data.BackgroundJobRange;
                            queue: string | null;
                            dashboard: App.Http.Data.Admin.Auditing.BackgroundJobs.AdminBackgroundJobDashboardData;
                        };
                        export type AdminBackgroundJobRunData = {
                            id: string;
                            job_name: string;
                            status: App.Domains.BackgroundJobs.Data.BackgroundJobRunStatus;
                            is_stuck: boolean;
                            queue: string | null;
                            queue_label: string;
                            attempts: number;
                            max_attempts: number | null;
                            queued_at: string | null;
                            started_at: string | null;
                            completed_at: string | null;
                            duration_ms: number | null;
                            metadata: Record<string, JsonValue>;
                            exception_class: string | null;
                            error_message: string | null;
                        };
                        export type AdminBackgroundJobRunListData = {
                            id: string;
                            job_name: string;
                            status: App.Domains.BackgroundJobs.Data.BackgroundJobRunStatus;
                            is_stuck: boolean;
                            can_retry: boolean;
                            queue: string | null;
                            queue_label: string;
                            attempts: number;
                            max_attempts: number | null;
                            duration_ms: number | null;
                            exception_class: string | null;
                            queued_at: string | null;
                            completed_at: string | null;
                            created_at: string;
                            show_url: string;
                        };
                        export type AdminBackgroundJobRunListPageData = {
                            sort: string | null;
                            direction: "asc" | "desc" | null;
                            runs: AdminPaginator<App.Http.Data.Admin.Auditing.BackgroundJobs.AdminBackgroundJobRunListData>;
                            queueOptions: {
                                value: string;
                                label: string;
                            }[];
                            filters: {
                                search: string;
                                status: string;
                                queue: string;
                                job: string;
                                from: string;
                                to: string;
                            };
                            indexUrl: string;
                        };
                        export type AdminBackgroundJobRunPageData = {
                            can_retry: boolean;
                            back_link: { url: string; label: string };
                            recent_runs: App.Http.Data.Admin.Auditing.BackgroundJobs.AdminRecentBackgroundJobRunData[];
                            run: App.Http.Data.Admin.Auditing.BackgroundJobs.AdminBackgroundJobRunData;
                        };
                        export type AdminBackgroundJobStatisticsPageData = {
                            range: App.Domains.BackgroundJobs.Data.BackgroundJobRange;
                            jobs: {
                                jobName: string;
                                processed: number;
                                failed: number;
                                failureRate: number | null;
                                medianDurationMs: number | null;
                                p95DurationMs: number | null;
                                lastSucceededAt: string | null;
                                lastFailedAt: string | null;
                            }[];
                        };
                        export type AdminRecentBackgroundJobRunData = {
                            id: string;
                            status: App.Domains.BackgroundJobs.Data.BackgroundJobRunStatus;
                            is_stuck: boolean;
                            duration_ms: number | null;
                            queued_at: string | null;
                            created_at: string;
                        };
                        export type AdminScheduledTaskListPageData = {
                            generatedAt: string;
                            scheduledTasks: {
                                id: string;
                                name: string;
                                subtitle: string;
                                expression: string;
                                frequency: string;
                                timezone: string;
                                nextRunAt: string;
                                secondsUntilNextRun: number;
                                lastDueAt: string;
                                expectedToRun: boolean;
                                recentRuns: {
                                    id: string;
                                    status: App.Domains.BackgroundJobs.Data.ScheduledTaskRunStatus;
                                    startedAt: string;
                                    finishedAt: string | null;
                                    durationMs: number | null;
                                    exitCode: number | null;
                                    exceptionClass: string | null;
                                }[];
                                lastSkippedAt: string | null;
                                missed: boolean;
                            }[];
                        };
                    }
                    export namespace CommandExecutions {
                        export type AdminCommandExecutionData = {
                            id: string;
                            commandRoot: string;
                            commandInput: string | null;
                            worldUuid: string | null;
                            x: number | null;
                            y: number | null;
                            z: number | null;
                            pitch: number | null;
                            yaw: number | null;
                            actorType: string;
                            wasOp: boolean;
                            outcome: string | null;
                            createdAt: string;
                        };
                        export type AdminCommandExecutionListPageData = {
                            sort: string | null;
                            direction: "asc" | "desc" | null;
                            executions: AdminPaginator<
                                App.Http.Data.Admin.Auditing.CommandExecutions.AdminCommandExecutionData & {
                                    player: string | null;
                                }
                            >;
                            filters: {
                                search: string;
                                actor_type: string;
                                outcome: string;
                            };
                            indexUrl: string;
                        };
                    }
                    export namespace ItemContentAudits {
                        export type AdminItemContentAuditListData = {
                            id: string;
                            event_id: string;
                            occurred_at: string;
                            player: {
                                uuid: string;
                                name: string | null;
                            };
                            content_type: string;
                            moderation_status: string;
                            severity: string | null;
                            content_fields: Record<string, string>;
                            findings: {
                                field_path?: string;
                                category: string;
                                severity: string;
                                provider?: string;
                                match_count?: number;
                            }[];
                        };
                        export type AdminItemContentAuditListPageData = {
                            records: AdminPaginator<App.Http.Data.Admin.Auditing.ItemContentAudits.AdminItemContentAuditListData>;
                            filters: {
                                player: string;
                                from: string;
                                to: string;
                                content_type: string;
                                moderation_status: string;
                                category: string;
                                severity: string;
                                content: string;
                            };
                            contentTypes: string[];
                            moderationStatuses: string[];
                            severities: string[];
                        };
                    }
                    export namespace OpElevations {
                        export type AdminMinecraftPlayerReferenceData = {
                            id: number;
                            alias: string | null;
                        };
                        export type AdminOpElevationListPageData = {
                            sort: string | null;
                            direction: "asc" | "desc" | null;
                            elevations: AdminPaginator<App.Http.Data.Admin.Auditing.OpElevations.AdminPlayerOpElevationData>;
                        };
                        export type AdminOpElevationPageData = {
                            elevation: App.Http.Data.Admin.Auditing.OpElevations.AdminPlayerOpElevationData;
                            commands: AdminPaginator<App.Http.Data.Admin.Auditing.CommandExecutions.AdminCommandExecutionData>;
                            hasExpiredCommands: boolean;
                        };
                        export type AdminPlayerOpElevationData = {
                            id: number;
                            player: App.Http.Data.Admin.Auditing.OpElevations.AdminMinecraftPlayerReferenceData;
                            reason: string;
                            startedAt: string;
                            endedAt: string;
                            isActive: boolean;
                            grantor: string | null;
                            showUrl: string;
                        };
                    }
                }
                export namespace Manage {
                    export type AdminDiscordRoleMappingListPageData = {
                        guild_id: string | null;
                        guild_configured: boolean;
                        roles: {
                            id: number;
                            name: string;
                        }[];
                        mappings: {
                            id: number;
                            role_id: number;
                            role_name: string;
                            discord_role_id: string;
                            enabled: boolean;
                        }[];
                    };
                    export type AdminManageHomePageData = {
                        recentActivities: App.Http.Data.Admin.Manage.ManageHomeRecentActivityData[];
                        activityUrl?: string;
                    };
                    export type ManageHomeRecentActivityData = {
                        id: string;
                        actor: string;
                        avatarUuid: string | null;
                        action: string;
                        event: string;
                        subject: string;
                        createdAt: string;
                    };
                    export namespace Accounts {
                        export type AdminAccountActivationData = {
                            id: number;
                            account_id: number;
                            created_at: string | null;
                            updated_at: string | null;
                            expires_at: string;
                        };
                        export type AdminAccountBadgeData = {
                            id: number;
                            display_name: string;
                            unicode_icon: string;
                            list_hidden: boolean;
                            created_at: string | null;
                            updated_at: string | null;
                            accounts_count?: number | null;
                            pivot?: App.Http.Data.Admin.Manage.Accounts.AdminAccountBadgePivotData | null;
                        };
                        export type AdminAccountBadgePivotData = {
                            account_id: number;
                            badge_id: number;
                        };
                        export type AdminAccountBadgeSelectPageData = {
                            badges: App.Http.Data.Admin.Manage.Accounts.AdminAccountBadgeData[];
                            account_badge_ids: number[];
                            account_id: number;
                        };
                        export type AdminAccountData = {
                            id: number;
                            username: string;
                            email: string;
                            activated: boolean;
                            is_deleted: boolean;
                            terms_accepted: number | boolean | null;
                            last_login_at: string | null;
                            is_totp_enabled: boolean;
                            created_at: string | null;
                            updated_at: string | null;
                            roles:
                                | App.Http.Data.Admin.Manage.Accounts.AdminAccountRoleData[]
                                | null;
                            badges:
                                | App.Http.Data.Admin.Manage.Accounts.AdminAccountBadgeData[]
                                | null;
                            trophies:
                                | App.Http.Data.Admin.Manage.Trophies.AdminTrophyData[]
                                | null;
                            milestones:
                                | App.Http.Data.Admin.Manage.Accounts.AdminAccountMilestoneData[]
                                | null;
                            minecraft_account:
                                | App.Http.Data.Admin.Manage.Players.AdminPlayerSummaryData[]
                                | null;
                            discord_account: App.Http.Data.Admin.Manage.Accounts.AdminDiscordAccountData | null;
                            donations:
                                | App.Http.Data.Admin.Manage.Donations.AdminDonationData[]
                                | null;
                            email_change_requests:
                                | App.Http.Data.Admin.Manage.Accounts.AdminEmailChangeData[]
                                | null;
                            activations:
                                | App.Http.Data.Admin.Manage.Accounts.AdminAccountActivationData[]
                                | null;
                        };
                        export type AdminAccountDeletionArchivePageData = {
                            account_id: number;
                            archive: Record<string, JsonValue>;
                        };
                        export type AdminAccountDeletionData = {
                            status: string;
                            risk_level: string | null;
                            risk_score: number | null;
                            reasons: string[];
                            outcomes: string[];
                            scrub_due_at: string | null;
                            archive_expires_at: string | null;
                            can_cancel: boolean;
                            has_archive: boolean;
                            email_match: string | null;
                            subscription_warning: string | null;
                        };
                        export type AdminAccountMilestoneData = {
                            id: number;
                            type_label: string;
                            requirement: string;
                            display_name: string;
                            unicode_icon: string;
                            reached_at: string;
                        };
                        export type AdminAccountOptionData = {
                            id: number;
                            username: string;
                        };
                        export type AdminAccountPageData = {
                            account: App.Http.Data.Admin.Manage.Accounts.AdminAccountData;
                            deletion: App.Http.Data.Admin.Manage.Accounts.AdminAccountDeletionData | null;
                        };
                        export type AdminAccountPlayerSelectPageData = {
                            account_id: number;
                        };
                        export type AdminAccountRoleData = {
                            id: number;
                            name: string;
                            alias: string | null;
                            is_default: boolean;
                            is_admin: boolean;
                            minecraft_name: string | null;
                            minecraft_display_name: string;
                            minecraft_hover_text: string;
                            display_priority: number | null;
                            role_type: string | null;
                            additional_homes: number | null;
                            pivot?: App.Http.Data.Admin.Manage.Accounts.AdminAccountRolePivotData | null;
                        };
                        export type AdminAccountRolePivotData = {
                            account_id: number;
                            role_id: number;
                        };
                        export type AdminAccountRoleSelectPageData = {
                            roles: App.Http.Data.Admin.Manage.Accounts.AdminAccountRoleData[];
                            account_role_ids: number[];
                            account_id: number;
                        };
                        export type AdminDiscordAccountData = {
                            provider_user_id: string;
                            username: string | null;
                        };
                        export type AdminEmailChangeData = {
                            id: number;
                            account_id: number;
                            email: string;
                            created_at: string | null;
                            updated_at: string | null;
                            expires_at: string;
                        };
                    }
                    export namespace Badges {
                        export type AdminBadgeEditPageData = {
                            badge: App.Http.Data.Admin.Manage.Accounts.AdminAccountBadgeData;
                        };
                    }
                    export namespace Bans {
                        export type AdminGameIPBanData = {
                            id: number;
                            banner_player_id: number | null;
                            unbanner_player_id: number | null;
                            ip_address: string;
                            reason: string | null;
                            created_at: string | null;
                            updated_at: string | null;
                            unbanned_at: string | null;
                            unban_type: App.Domains.MinecraftBans.Data.UnbanType | null;
                            banner_player?: App.Http.Data.Admin.Manage.Players.AdminPlayerSummaryData | null;
                            unbanner_player?: App.Http.Data.Admin.Manage.Players.AdminPlayerSummaryData | null;
                        };
                        export type AdminGamePlayerBanData = {
                            id: number;
                            banned_player_id: number;
                            banned_alias_at_time: string | null;
                            banner_player_id: number | null;
                            reason: string | null;
                            additional_info: string | null;
                            expires_at: string | null;
                            created_at: string | null;
                            updated_at: string | null;
                            unbanned_at: string | null;
                            unbanner_player_id: number | null;
                            unban_type: App.Domains.MinecraftBans.Data.UnbanType | null;
                            banned_player: App.Http.Data.Admin.Manage.Players.AdminPlayerSummaryData;
                            banner_player?: App.Http.Data.Admin.Manage.Players.AdminPlayerSummaryData | null;
                            unbanner_player?: App.Http.Data.Admin.Manage.Players.AdminPlayerSummaryData | null;
                        };
                        export type AdminIPBanEditPageData = {
                            ban: App.Http.Data.Admin.Manage.Bans.AdminGameIPBanData;
                        };
                        export type AdminPlayerBanEditPageData = {
                            ban: App.Http.Data.Admin.Manage.Bans.AdminGamePlayerBanData;
                        };
                    }
                    export namespace Donations {
                        export type AdminDonationData = {
                            id: number;
                            account_id: number | null;
                            amount: number;
                            amount_aud: number;
                            created_at: string | null;
                            updated_at: string | null;
                            account?: App.Http.Data.Admin.Manage.Accounts.AdminAccountData | null;
                            payment?: App.Http.Data.Admin.Manage.Donations.AdminPaymentData | null;
                        };
                        export type AdminDonationPageData = {
                            donation: App.Http.Data.Admin.Manage.Donations.AdminDonationData;
                        };
                        export type AdminDonationPerkCreatePageData = {
                            tiers: {
                                id: number;
                                name: string;
                            }[];
                        };
                        export type AdminDonationPerkData = {
                            id: number;
                            account_id: number;
                            donation_id: number;
                            donation_tier_id: number | null;
                            is_active: boolean;
                            expires_at: string | null;
                            account_username: string | null;
                            donation_tier_name: string | null;
                        };
                        export type AdminDonationPerkEditPageData = {
                            perk: App.Http.Data.Admin.Manage.Donations.AdminDonationPerkData;
                            tiers: {
                                id: number;
                                name: string;
                            }[];
                        };
                        export type AdminPaymentData = {
                            payment_id: number;
                            paid_currency: string;
                            paid_unit_amount: number;
                            original_currency: string;
                            original_unit_amount: number;
                            unit_quantity: number;
                            created_at: string | null;
                            updated_at: string | null;
                        };
                    }
                    export namespace Events {
                        export type AdminEventData = {
                            id: number;
                            title: string;
                            description: string | null;
                            starts_on: string;
                            ends_on: string;
                            trophies_count: number;
                        };
                        export type AdminEventEditPageData = {
                            event: App.Http.Data.Admin.Manage.Events.AdminEventData;
                        };
                        export type AdminEventOptionData = {
                            id: number;
                            title: string;
                        };
                    }
                    export namespace Homes {
                        export type AdminHomeCreatePageData = {
                            worlds: App.Http.Data.Admin.Manage.Minecraft.MinecraftWorldData[];
                        };
                        export type AdminHomeData = {
                            id: number;
                            name: string;
                            world_uuid: string;
                            world_name: string;
                            x: number;
                            y: number;
                            z: number;
                            pitch: string;
                            yaw: string;
                            created_at: string | null;
                            updated_at: string | null;
                            player?: App.Http.Data.Admin.Manage.Players.AdminPlayerSummaryData | null;
                        };
                        export type AdminHomeEditPageData = {
                            home: App.Http.Data.Admin.Manage.Homes.AdminHomeData;
                            worlds: App.Http.Data.Admin.Manage.Minecraft.MinecraftWorldData[];
                        };
                    }
                    export namespace Milestones {
                        export type AdminMilestoneCreatePageData = {
                            types: App.Http.Data.Admin.Manage.Milestones.AdminMilestoneTypeData[];
                        };
                        export type AdminMilestoneData = {
                            id: number;
                            type: App.Domains.Milestones.Data.MilestoneType;
                            type_label: string;
                            threshold: number;
                            requirement: string;
                            display_name: string;
                            unicode_icon: string;
                            accounts_count: number;
                        };
                        export type AdminMilestoneEditPageData = {
                            milestone: App.Http.Data.Admin.Manage.Milestones.AdminMilestoneData;
                            types: App.Http.Data.Admin.Manage.Milestones.AdminMilestoneTypeData[];
                        };
                        export type AdminMilestoneTypeData = {
                            value: App.Domains.Milestones.Data.MilestoneType;
                            label: string;
                            unit: string;
                            max_threshold: number;
                        };
                    }
                    export namespace Minecraft {
                        export type AdminMinecraftConfigPageData = {
                            config: App.Http.Data.Admin.Manage.Minecraft.MinecraftConfigPageData;
                        };
                        export type AdminWarpCreatePageData = {
                            worlds: App.Http.Data.Admin.Manage.Minecraft.MinecraftWorldData[];
                        };
                        export type AdminWarpData = {
                            id: number;
                            name: string;
                            world_uuid: string;
                            world_name: string;
                            x: number;
                            y: number;
                            z: number;
                            pitch: string;
                            yaw: string;
                            created_at: string | null;
                            updated_at: string | null;
                        };
                        export type AdminWarpEditPageData = {
                            warp: App.Http.Data.Admin.Manage.Minecraft.AdminWarpData;
                            worlds: App.Http.Data.Admin.Manage.Minecraft.MinecraftWorldData[];
                        };
                        export type AdminWorldEditPageData = {
                            world: App.Http.Data.Admin.Manage.Minecraft.MinecraftWorldData;
                        };
                        export type MinecraftConfigPageData = {
                            version: number;
                            config: JsonValue;
                            created_at: string;
                            updated_at: string;
                        };
                        export type MinecraftWorldData = {
                            id: number;
                            name: string;
                            uuid: string;
                            created_at: string | null;
                            updated_at: string | null;
                        };
                    }
                    export namespace PassportClients {
                        export type AdminPassportClientData = {
                            id: number;
                            name: string;
                            grant_types: string[];
                            redirect_uris: string[];
                            confidential: boolean;
                            revoked: boolean;
                            is_trusted: boolean;
                        };
                        export type AdminPassportClientEditPageData = {
                            client: App.Http.Data.Admin.Manage.PassportClients.AdminPassportClientData;
                            regenerated_client_secret: string | null;
                        };
                        export type AdminPassportClientListPageData = {
                            clients: App.Http.Data.Admin.Manage.PassportClients.AdminPassportClientData[];
                            created_client_secret: string | null;
                        };
                    }
                    export namespace Permissions {
                        export type AdminPermissionData = {
                            name: string;
                        };
                        export type AdminPermissionListPageData = {
                            available_permissions: App.Http.Data.Admin.Manage.Permissions.AdminPermissionData[];
                        };
                    }
                    export namespace PlayerMail {
                        export type AdminPlayerMailListPageData = {
                            sort: string | null;
                            direction: "asc" | "desc" | null;
                            broadcasts: AdminPaginator<App.Http.Data.Admin.Manage.PlayerMail.PlayerMailBroadcastSummaryData>;
                            filters: {
                                search: string;
                                status: string;
                            };
                        };
                        export type AdminPlayerMailPageData = {
                            broadcast: App.Http.Data.Admin.Manage.PlayerMail.PlayerMailBroadcastPageData;
                            audienceEstimate: number;
                            backUrl: string;
                        };
                        export type PlayerMailBroadcastPageData = {
                            id: number;
                            subject: string;
                            body: string;
                            sender: string;
                            status: App.Domains.MinecraftPlayerMail.Data.PlayerMailBroadcastStatus;
                            recipients_count: number;
                            created_at: string;
                            started_at: string | null;
                            completed_at: string | null;
                        };
                        export type PlayerMailBroadcastSummaryData = {
                            id: number;
                            subject: string;
                            sender: string;
                            recipients_count: number;
                            status: App.Domains.MinecraftPlayerMail.Data.PlayerMailBroadcastStatus;
                            created_at: string;
                        };
                        export type PlayerMailComposePageData = {
                            recipientCount: number;
                            sender: string;
                        };
                    }
                    export namespace Players {
                        export type AdminPlayerData = {
                            id: number;
                            uuid: string;
                            alias: string | null;
                            nickname: string | null;
                            muted: boolean;
                            connection_flagged: boolean;
                            walk_speed: number;
                            fly_speed: number;
                            last_location_world_uuid: string | null;
                            last_location_x: number | null;
                            last_location_y: number | null;
                            last_location_z: number | null;
                            last_location_pitch: number | null;
                            last_location_yaw: number | null;
                            votes_count?: number;
                            play_time: number;
                            afk_time: number;
                            blocks_placed: number;
                            blocks_destroyed: number;
                            blocks_travelled: number;
                            account_id: number | null;
                            account?: App.Http.Data.Admin.Manage.Accounts.AdminAccountOptionData | null;
                            last_seen_at: string | null;
                            last_connected_at: string | null;
                            created_at: string | null;
                            updated_at: string | null;
                        };
                        export type AdminPlayerListData = {
                            id: number;
                            uuid: string;
                            alias: string | null;
                            account: App.Http.Data.Admin.Manage.Accounts.AdminAccountOptionData | null;
                            last_seen_at: string | null;
                            created_at: string | null;
                            updated_at: string | null;
                        };
                        export type AdminPlayerPageData = {
                            player: App.Http.Data.Admin.Manage.Players.AdminPlayerData;
                        };
                        export type AdminPlayerSummaryData = {
                            id: number;
                            uuid: string;
                            alias: string | null;
                        };
                        export type MinecraftPlayerIpData = {
                            id: number;
                            player_id: number;
                            ip: string;
                            times_connected: number;
                            created_at: string | null;
                            updated_at: string | null;
                        };
                        export type MinecraftPlayerSessionData = {
                            id: number;
                            player_id: number;
                            seconds: number | null;
                            starts_at: string;
                            ends_at: string | null;
                        };
                    }
                    export namespace Roles {
                        export type AdminRoleData = {
                            id: number;
                            name: string;
                            alias: string | null;
                            is_default: boolean;
                            is_admin: boolean;
                            minecraft_name: string | null;
                            minecraft_display_name: string | null;
                            minecraft_hover_text: string | null;
                            display_priority: number | null;
                            role_type: string | null;
                            additional_homes: number | null;
                            accounts_count?: number | null;
                            permissions_count?: number | null;
                            permission_names?: string[] | null;
                        };
                        export type AdminRoleEditPageData = {
                            role: App.Http.Data.Admin.Manage.Roles.AdminRoleData;
                        };
                        export type AdminRolePermissionSelectPageData = {
                            available_permissions: App.Http.Data.Admin.Manage.Permissions.AdminPermissionData[];
                            role_permissions: string[];
                            role_id: number;
                        };
                    }
                    export namespace Servers {
                        export type AdminServerData = {
                            id: number;
                            name: string;
                            ip: string;
                            ip_alias: string | null;
                            port: string | null;
                            created_at: string | null;
                            updated_at: string | null;
                        };
                        export type AdminServerEditPageData = {
                            server: App.Http.Data.Admin.Manage.Servers.AdminServerData;
                        };
                        export type AdminServerListPageData = {
                            sort: string | null;
                            direction: "asc" | "desc" | null;
                            servers: App.Http.Data.Admin.Manage.Servers.AdminServerData[];
                        };
                        export type AdminServerTokenCreatePageData = {
                            servers: {
                                id: number;
                                name: string;
                            }[];
                        };
                        export type AdminServerTokenData = {
                            id: number;
                            description: string | null;
                            allowed_ips: string | null;
                            server_id: number;
                            server_name: string | null;
                            created_at: string | null;
                            updated_at: string | null;
                        };
                        export type AdminServerTokenEditPageData = {
                            token: App.Http.Data.Admin.Manage.Servers.AdminServerTokenData;
                            servers: {
                                id: number;
                                name: string;
                            }[];
                        };
                        export type AdminServerTokenListPageData = {
                            sort: string | null;
                            direction: "asc" | "desc" | null;
                            tokens: App.Http.Data.Admin.Manage.Servers.AdminServerTokenData[];
                            revealed_token: string | null;
                        };
                    }
                    export namespace Shop {
                        export type AdminCosmeticCreatePageData = {
                            slots: App.Http.Data.Admin.Manage.Shop.AdminCosmeticSlotData[];
                        };
                        export type AdminCosmeticData = {
                            id: number;
                            key: string;
                            slot: App.Domains.Cosmetics.Data.CosmeticSlot;
                            slot_label: string;
                            name: string;
                            settings: Record<string, JsonValue>;
                            status: App.Domains.Cosmetics.Data.CosmeticStatus;
                            status_label: string;
                        };
                        export type AdminCosmeticEditPageData = {
                            cosmetic: App.Http.Data.Admin.Manage.Shop.AdminCosmeticData;
                            slots: App.Http.Data.Admin.Manage.Shop.AdminCosmeticSlotData[];
                        };
                        export type AdminCosmeticFieldData = {
                            name: string;
                            kind: App.Domains.Cosmetics.Data.CosmeticSettingKind;
                            is_required: boolean;
                            min: number;
                            max: number;
                            options: string[];
                            fields: App.Http.Data.Admin.Manage.Shop.AdminCosmeticFieldData[];
                        };
                        export type AdminCosmeticSlotData = {
                            value: App.Domains.Cosmetics.Data.CosmeticSlot;
                            label: string;
                            fields: App.Http.Data.Admin.Manage.Shop.AdminCosmeticFieldData[];
                        };
                        export type AdminCurrencyPaymentData = {
                            id: number;
                            account_id: number | null;
                            account_username: string | null;
                            product_name: string;
                            currency_amount: number | null;
                            amount_paid: string;
                            amount_refunded: string | null;
                            payment_status: string;
                            currency_status: string;
                            created_at: string | null;
                        };
                        export type AdminPerkCreatePageData = {
                            allowed_permission_nodes: string[];
                            cosmetics: {
                                id: number;
                                name: string;
                            }[];
                        };
                        export type AdminPerkData = {
                            id: number;
                            name: string;
                            description: string | null;
                            additional_homes: number;
                            stacking: string;
                            max_quantity: number | null;
                            permission_nodes: string[];
                            cosmetic_ids: number[];
                            has_grants: boolean;
                            is_deletable: boolean;
                        };
                        export type AdminPerkEditPageData = {
                            perk: App.Http.Data.Admin.Manage.Shop.AdminPerkData;
                            allowed_permission_nodes: string[];
                            cosmetics: {
                                id: number;
                                name: string;
                            }[];
                        };
                        export type AdminProductData = {
                            id: number;
                            name: string;
                            description: string | null;
                            currency_amount: number;
                            price_id: string;
                            price: string | null;
                            is_listed: boolean;
                        };
                        export type AdminProductEditPageData = {
                            product: App.Http.Data.Admin.Manage.Shop.AdminProductData;
                        };
                        export type AdminPurchaseData = {
                            id: number;
                            account_id: number;
                            account_username: string | null;
                            item_name: string;
                            price: number;
                            status: string;
                            created_at: string | null;
                        };
                        export type AdminShopItemCreatePageData = {
                            perks: {
                                id: number;
                                name: string;
                            }[];
                        };
                        export type AdminShopItemData = {
                            id: number;
                            name: string;
                            description: string | null;
                            price: number;
                            is_listed: boolean;
                            perks: App.Http.Data.Admin.Manage.Shop.AdminShopItemPerkData[];
                        };
                        export type AdminShopItemEditPageData = {
                            item: App.Http.Data.Admin.Manage.Shop.AdminShopItemData;
                            perks: {
                                id: number;
                                name: string;
                            }[];
                        };
                        export type AdminShopItemPerkData = {
                            perk_id: number;
                            name: string;
                            duration_months: number | null;
                            duration_label: string;
                        };
                    }
                    export namespace Trophies {
                        export type AdminTrophyCreatePageData = {
                            events: App.Http.Data.Admin.Manage.Events.AdminEventOptionData[];
                            account: App.Http.Data.Admin.Manage.Accounts.AdminAccountOptionData | null;
                            event_id: number | null;
                        };
                        export type AdminTrophyData = {
                            id: number;
                            account: App.Http.Data.Admin.Manage.Accounts.AdminAccountOptionData;
                            event_id: number | null;
                            event_name: string | null;
                            event_title: string;
                            placement: number | null;
                            awarded_on: string | null;
                        };
                        export type AdminTrophyEditPageData = {
                            trophy: App.Http.Data.Admin.Manage.Trophies.AdminTrophyData;
                            events: App.Http.Data.Admin.Manage.Events.AdminEventOptionData[];
                        };
                    }
                    export namespace Warnings {
                        export type AdminPlayerWarningData = {
                            id: number;
                            warned_player_id: number;
                            warner_player_id: number;
                            reason: string;
                            additional_info: string | null;
                            weight: number;
                            is_acknowledged: boolean;
                            acknowledged_at: string | null;
                            created_at: string | null;
                            updated_at: string | null;
                            warned_player: App.Http.Data.Admin.Manage.Players.AdminPlayerSummaryData;
                            warner_player: App.Http.Data.Admin.Manage.Players.AdminPlayerSummaryData;
                        };
                        export type AdminWarningEditPageData = {
                            warning: App.Http.Data.Admin.Manage.Warnings.AdminPlayerWarningData;
                        };
                    }
                }
                export namespace Review {
                    export type AdminReviewDiscussionData = {
                        id: number;
                        status: App.Domains.ReviewDiscussions.Data.ReviewDiscussionStatus;
                        thread_url: string | null;
                        messages: App.Http.Data.Admin.Review.AdminReviewDiscussionMessageData[];
                        next_cursor: string | null;
                    };
                    export type AdminReviewDiscussionMessageData = {
                        id: number;
                        discord_user_id: string;
                        author_username: string;
                        author_display_name: string | null;
                        author_avatar_url: string | null;
                        author_is_bot: boolean;
                        content: string | null;
                        attachments:
                            | {
                                  id: string;
                                  filename: string;
                                  url: string;
                                  content_type: string | null;
                                  size: number | null;
                              }[]
                            | null;
                        discord_created_at: string;
                        discord_edited_at: string | null;
                        discord_deleted_at: string | null;
                        discord_url: string | null;
                    };
                    export type AdminReviewHomePageData = {
                        oldestPending: App.Http.Data.Admin.Review.ReviewHomeOldestPendingData;
                    };
                    export type ReviewHomeOldestPendingData = {
                        pending_appeals: string | null;
                        pending_build_rank_apps: string | null;
                        pending_player_reports: string | null;
                        pending_security_alerts: string | null;
                        pending_staff_apps: string | null;
                    };
                    export namespace BanAppeals {
                        export type AdminBanAppealData = {
                            id: number;
                            status: App.Domains.MinecraftBanAppeals.Data.BanAppealStatus | null;
                            email: string | null;
                            minecraft_uuid: string | null;
                            date_of_ban: string | null;
                            ban_reason: string | null;
                            unban_reason: string | null;
                            decided_at: string | null;
                            decision_note: string | null;
                            account?: App.Http.Data.Admin.Manage.Accounts.AdminAccountData | null;
                            game_player_ban?: App.Http.Data.Admin.Manage.Bans.AdminGamePlayerBanData | null;
                            decider_player?: App.Http.Data.Admin.Manage.Players.AdminPlayerSummaryData | null;
                            created_at: string | null;
                        };
                        export type AdminBanAppealPageData = {
                            banAppeal: App.Http.Data.Admin.Review.BanAppeals.AdminBanAppealData;
                        };
                    }
                    export namespace BuilderRanks {
                        export type AdminBuilderRankApplicationData = {
                            id: number;
                            account_id: number;
                            minecraft_alias: string;
                            current_builder_rank: string;
                            build_location: string;
                            build_description: string;
                            additional_notes: string | null;
                            status: App.Domains.MinecraftBuilderRankApplications.Data.ApplicationStatus;
                            denied_reason: string | null;
                            closed_at: string | null;
                            created_at: string | null;
                            updated_at: string | null;
                            account?: App.Http.Data.Admin.Manage.Accounts.AdminAccountData | null;
                        };
                        export type AdminBuilderRankApplicationPageData = {
                            application: App.Http.Data.Admin.Review.BuilderRanks.AdminBuilderRankApplicationData;
                            buildRoles: App.Http.Data.Admin.Manage.Roles.AdminRoleData[];
                            canViewDiscussion: boolean;
                            discussion: App.Http.Data.Admin.Review.AdminReviewDiscussionData | null;
                        };
                    }
                    export namespace PlayerReports {
                        export type AdminPlayerReportData = {
                            id: number;
                            reporter_name: string;
                            reporter_contact: string;
                            reporter_email: string | null;
                            reporter_account: string | null;
                            reported_player_name: string;
                            subject: string;
                            details: string;
                            visibility: string;
                            status: string;
                            completion_message: string | null;
                            resolved_at: string | null;
                            assignees: {
                                id: number;
                                name: string;
                                alias: string | null;
                                uuid: string | null;
                            }[];
                            attachments: {
                                id: number;
                                name: string;
                                url: string;
                                mime_type: string;
                                preview_url: string | null;
                            }[];
                            created_at: string;
                        };
                        export type AdminPlayerReportListPageData = {
                            reports: AdminPaginator<App.Http.Data.Admin.Review.PlayerReports.AdminPlayerReportData>;
                            filters: {
                                status: string;
                            };
                        };
                        export type AdminPlayerReportPageData = {
                            report: App.Http.Data.Admin.Review.PlayerReports.AdminPlayerReportData;
                            currentAccountId: number;
                            canAssignCurrentAccount: boolean;
                            canUpdate: boolean;
                        };
                    }
                    export namespace SecurityAlerts {
                        export type AdminSecurityAlertData = {
                            id: string;
                            event_id: string;
                            severity: string;
                            status: string;
                            type: string;
                            detector: string;
                            occurred_at: string;
                            player: {
                                uuid: string | null;
                                name: string | null;
                            } | null;
                            title: string;
                            description: string;
                            deduplication_key: string;
                            evidence: Record<string, JsonValue>;
                            occurrence_count: number;
                            first_seen_at: string;
                            last_seen_at: string;
                            closed_at: string | null;
                            closed_by_name: string | null;
                            resolution_reason: string | null;
                            assignee: { id: number; name: string } | null;
                            activities: Array<{
                                id: number;
                                action: string;
                                note: string | null;
                                is_own: boolean;
                                actor: string | null;
                                metadata: Record<string, JsonValue> | null;
                                created_at: string;
                            }>;
                        };
                        export type AdminSecurityAlertListData = {
                            id: string;
                            severity: string;
                            status: string;
                            type: string;
                            player_name: string | null;
                            player_uuid: string | null;
                            first_seen_at: string;
                            last_seen_at: string;
                            occurrence_count: number;
                            assigned_to: number | null;
                            assignee_name: string | null;
                        };
                        export type AdminSecurityAlertListPageData = {
                            alerts: AdminPaginator<App.Http.Data.Admin.Review.SecurityAlerts.AdminSecurityAlertListData>;
                            filters: {
                                status: string;
                                severity: string;
                                type: string;
                                player: string;
                                assigned_to: string;
                            };
                            typeOptions: string[];
                            staffOptions: {
                                id: number;
                                name: string;
                            }[];
                        };
                        export type AdminSecurityAlertPageData = {
                            alert: App.Http.Data.Admin.Review.SecurityAlerts.AdminSecurityAlertData;
                            relatedAudits: Array<{
                                id: number;
                                event: string;
                                created_at: string;
                            }>;
                            canUpdate: boolean;
                        };
                    }
                    export namespace StaffApplications {
                        export type AdminStaffApplicationData = {
                            id: number;
                            account_id: number;
                            minecraft_alias: string;
                            discord_username: string;
                            real_name: string;
                            age: number;
                            pronouns: string;
                            services_used: string[];
                            country: string;
                            timezone: string;
                            has_been_banned: boolean;
                            ban_explanation: string | null;
                            recommended_by: string;
                            team: App.Domains.StaffApplications.Data.StaffTeam;
                            motivation: string;
                            additional_information: string;
                            other_server_positions: string;
                            status: App.Domains.StaffApplications.Data.StaffApplicationStatus;
                            denied_reason: string | null;
                            closed_at: string | null;
                            created_at: string | null;
                            account?: App.Http.Data.Admin.Manage.Accounts.AdminAccountData | null;
                        };
                        export type AdminStaffApplicationPageData = {
                            application: App.Http.Data.Admin.Review.StaffApplications.AdminStaffApplicationData;
                            canViewDiscussion: boolean;
                            canDecide: boolean;
                            discussion: App.Http.Data.Admin.Review.AdminReviewDiscussionData | null;
                        };
                    }
                }
            }
            export namespace Api {
                export namespace v3 {
                    export namespace Bans {
                        export type PlayerBanEventResultData = {
                            status: App.Domains.MinecraftBans.Data.PlayerBanEventStatus;
                            state_version: number;
                            is_banned?: boolean;
                            ban?: App.Domains.MinecraftEventBus.Data.MinecraftPlayerBanData;
                        };
                    }
                    export namespace Builds {
                        export type MinecraftBuildData = {
                            id: number;
                            player_id: number;
                            name: string;
                            description: string | null;
                            lore: string | null;
                            votes: number;
                            world: string;
                            x: number;
                            y: number;
                            z: number;
                            pitch: string;
                            yaw: string;
                            created_at: string | null;
                            updated_at: string | null;
                            player?: App.Http.Data.Api.v3.Players.MinecraftPlayerData | null;
                        };
                    }
                    export namespace Players {
                        export type MinecraftPlayerData = {
                            id: number;
                            uuid: string;
                            alias: string | null;
                            nickname: string | null;
                            muted: number;
                            connection_flagged: boolean;
                            walk_speed: number;
                            fly_speed: number;
                            teleport_mode: App.Domains.MinecraftPlayers.Data.TeleportMode | null;
                            move_mode: App.Domains.MinecraftPlayers.Data.MoveMode | null;
                            last_location_world_uuid: string | null;
                            last_location_x: number | null;
                            last_location_y: number | null;
                            last_location_z: number | null;
                            last_location_pitch: number | null;
                            last_location_yaw: number | null;
                            sessions: number;
                            play_time: number;
                            afk_time: number;
                            blocks_placed: number;
                            blocks_destroyed: number;
                            blocks_travelled: number;
                            deaths: number;
                            mob_kills: number;
                            player_kills: number;
                            account_id: number | null;
                            last_seen_at: string | null;
                            last_connected_at: string | null;
                            created_at: string | null;
                            updated_at: string | null;
                        };
                        export type MinecraftPlayerTeleportData = {
                            id: string;
                            from: App.Http.Data.Api.v3.Players.MinecraftTeleportLocationData;
                            to: App.Http.Data.Api.v3.Players.MinecraftTeleportLocationData;
                            teleported_at: string;
                        };
                        export type MinecraftTeleportLocationData = {
                            world_uuid: string;
                            world_name: string;
                            x: number;
                            y: number;
                            z: number;
                            pitch: number;
                            yaw: number;
                        };
                        export namespace Homes {
                            export type MinecraftHomeData = {
                                id: number;
                                player_id: number;
                                name: string;
                                world_uuid: string;
                                world_name: string;
                                x: number;
                                y: number;
                                z: number;
                                pitch: string;
                                yaw: string;
                                created_at: string | null;
                                updated_at: string | null;
                            };
                        }
                        export namespace Mail {
                            export type PlayerMailApiData = {
                                id: number;
                                category: App.Domains.MinecraftPlayerMail.Data.MailCategory;
                                sender: string;
                                subject: string;
                                body: string;
                                read_at: string | null;
                                received_at: string | null;
                            };
                            export type PlayerMailInboxData = {
                                id: number;
                                category: App.Domains.MinecraftPlayerMail.Data.MailCategory;
                                sender: string;
                                subject: string;
                                read_at: string | null;
                                received_at: string | null;
                            };
                        }
                        export namespace Social {
                            export type FriendRequestResultData = {
                                outcome: App.Domains.Social.Data.FriendRequestOutcome;
                            };
                            export type FriendRequestsData = {
                                incoming: App.Http.Data.Api.v3.Players.Social.SocialAccountData[];
                                outgoing: App.Http.Data.Api.v3.Players.Social.SocialAccountData[];
                            };
                            export type SocialAccountData = {
                                name: string;
                                uuids: string[];
                                since: string;
                            };
                        }
                    }
                    export namespace Server {
                        export type ItemContentAuditMetadataData = {
                            world_uuid?: string;
                            x?: number;
                            y?: number;
                            z?: number;
                            page_count?: number;
                            title?: string;
                            author?: string;
                            item_type?: string;
                            quantity?: number;
                        };
                        export type MinecraftCosmeticData = {
                            id: string;
                            name: string;
                            schema_version: number;
                            settings: object;
                        };
                        export type MinecraftCosmeticsData = {
                            cosmetics: App.Http.Data.Api.v3.Server.MinecraftCosmeticData[];
                        };
                        export type MinecraftPlayerStatsData = {
                            afk_time?: number;
                            blocks_placed?: number;
                            blocks_destroyed?: number;
                            blocks_travelled?: number;
                            deaths?: number;
                            mob_kills?: number;
                            player_kills?: number;
                        };
                        export type MinecraftServerEventData = {
                            id: number;
                            type: App.Domains.MinecraftEventBus.Data.ServerEventType;
                            key: string | null;
                            mail: App.Domains.MinecraftEventBus.Data.ServerMailEventData | null;
                        };
                        export type MinecraftServerEventsData = {
                            events: App.Http.Data.Api.v3.Server.MinecraftServerEventData[];
                        };
                        export type PlayerOpElevationApiData = {
                            id: number;
                            player_id: number;
                            reason: string;
                            started_at: string;
                            ended_at: string;
                        };
                        export type SecurityAlertEvidenceData = {
                            findings: App.Http.Data.Api.v3.Server.SecurityAlertFindingData[];
                            truncated?: boolean;
                            included_findings?: number;
                            total_findings?: number;
                            omitted_findings?: number;
                            connection_flagged?: boolean;
                        };
                        export type SecurityAlertFindingData = {
                            rule_identifier: string;
                            severity?: App.Domains.SecurityAlerts.Data.SecurityAlertSeverity;
                            explanation: string;
                            location: string;
                            item_fingerprint: string;
                            item_metadata: Record<string, string>;
                            evidence: string;
                        };
                        export namespace Connection {
                            export type AccountApiData = {
                                id: number;
                                last_login_at: string | null;
                                created_at: string | null;
                                updated_at: string | null;
                                username: string | null;
                                activated: boolean;
                                is_totp_enabled: boolean;
                                terms_accepted: boolean;
                            };
                            export type MinecraftConnectionAuthData = {
                                bans: App.Http.Data.Api.v3.Server.Connection.MinecraftConnectionBansData | null;
                                player: App.Http.Data.Api.v3.Server.Connection.MinecraftConnectionPlayerData | null;
                            };
                            export type MinecraftConnectionBadgeData = {
                                display_name: string;
                                unicode_icon: string;
                            };
                            export type MinecraftConnectionBansData = {
                                uuid: App.Domains.MinecraftEventBus.Data.MinecraftPlayerBanData | null;
                                ip: App.Domains.MinecraftEventBus.Data.GameIPBanApiData | null;
                            };
                            export type MinecraftConnectionCosmeticData = {
                                id: string;
                                expires_at: string | null;
                            };
                            export type MinecraftConnectionLoadoutData = {
                                cosmetic_ids: string[];
                                changed_at: string;
                            };
                            export type MinecraftConnectionMilestoneData = {
                                display_name: string;
                                unicode_icon: string;
                            };
                            export type MinecraftConnectionPermissionGroupData =
                                {
                                    name: string;
                                    expires_at: string | null;
                                };
                            export type MinecraftConnectionPermissionNodeData =
                                {
                                    node: string;
                                    expires_at: string | null;
                                };
                            export type MinecraftConnectionPlayerData = {
                                roles: App.Http.Data.Api.v3.Server.Connection.MinecraftConnectionRoleData[];
                                badges: App.Http.Data.Api.v3.Server.Connection.MinecraftConnectionBadgeData[];
                                trophies: App.Http.Data.Api.v3.Server.Connection.MinecraftConnectionTrophyData[];
                                milestones: App.Http.Data.Api.v3.Server.Connection.MinecraftConnectionMilestoneData[];
                                permission_groups: App.Http.Data.Api.v3.Server.Connection.MinecraftConnectionPermissionGroupData[];
                                permission_nodes: App.Http.Data.Api.v3.Server.Connection.MinecraftConnectionPermissionNodeData[];
                                cosmetics: App.Http.Data.Api.v3.Server.Connection.MinecraftConnectionCosmeticData[];
                                account: App.Http.Data.Api.v3.Server.Connection.AccountApiData | null;
                                player: App.Domains.MinecraftEventBus.Data.MinecraftPlayerApiData;
                                loadout: App.Http.Data.Api.v3.Server.Connection.MinecraftConnectionLoadoutData | null;
                                elevation: App.Http.Data.Api.v3.Server.PlayerOpElevationApiData | null;
                                social: App.Http.Data.Api.v3.Server.Connection.MinecraftConnectionSocialData;
                            };
                            export type MinecraftConnectionRoleData = {
                                id: number;
                                name: string;
                                minecraft_name: string | null;
                                minecraft_hover_text: string | null;
                                minecraft_display_name: string | null;
                                role_type: string | null;
                                display_priority: number | null;
                            };
                            export type MinecraftConnectionSocialData = {
                                blocked_uuids: string[];
                                incoming_friend_requests: number;
                            };
                            export type MinecraftConnectionTrophyData = {
                                event_title: string;
                                placement: number | null;
                            };
                        }
                    }
                    export namespace Warps {
                        export type MinecraftWarpData = {
                            id: number;
                            name: string;
                            world_uuid: string;
                            world_name: string;
                            x: number;
                            y: number;
                            z: number;
                            pitch: string;
                            yaw: string;
                            created_at: string | null;
                            updated_at: string | null;
                        };
                        export type MinecraftWarpNameData = {
                            id: number;
                            name: string;
                        };
                    }
                }
            }
            export namespace Front {
                export namespace Account {
                    export namespace Settings {
                        export type SocialEntryData = {
                            id: number;
                            name: string;
                            avatarUuid: string | null;
                            since: string;
                        };
                    }
                }
            }
        }
        export namespace Routes {
            export type RoutesApi =
                | "version"
                | "v3.discord.review-discussions.associate"
                | "v3.discord.review-discussions.messages.destroy"
                | "v3.discord.review-discussions.messages.upsert"
                | "v3.discord.review-discussions.update"
                | "v3.discord.users.roles"
                | "v3.players.mail.destroy"
                | "v3.players.mail.index"
                | "v3.players.mail.read"
                | "v3.players.mail.show"
                | "v3.players.mail.store"
                | "v3.players.mail.unread"
                | "v3.players.mail.unread-count";
            export type RoutesWebAdmin =
                | "manage.accounts.activate.destroy"
                | "manage.accounts.activate.send"
                | "manage.accounts.activate.update"
                | "manage.accounts.badges.index"
                | "manage.accounts.badges.update"
                | "manage.accounts.ban-appeals.index"
                | "manage.accounts.builder-ranks.index"
                | "manage.accounts.create"
                | "manage.accounts.deletion-archive.show"
                | "manage.accounts.deletion.destroy"
                | "manage.accounts.destroy"
                | "manage.accounts.discord.destroy"
                | "manage.accounts.discord.sync"
                | "manage.accounts.edit"
                | "manage.accounts.email-change.approve"
                | "manage.accounts.index"
                | "manage.accounts.mfa.destroy"
                | "manage.accounts.player.destroy"
                | "manage.accounts.players.create"
                | "manage.accounts.players.destroy"
                | "manage.accounts.players.store"
                | "manage.accounts.roles.index"
                | "manage.accounts.roles.update"
                | "manage.accounts.show"
                | "manage.accounts.store"
                | "manage.accounts.update"
                | "manage.badges.accounts"
                | "manage.badges.create"
                | "manage.badges.destroy"
                | "manage.badges.edit"
                | "manage.badges.index"
                | "manage.badges.show"
                | "manage.badges.store"
                | "manage.badges.update"
                | "manage.cosmetics.create"
                | "manage.cosmetics.edit"
                | "manage.cosmetics.index"
                | "manage.cosmetics.store"
                | "manage.cosmetics.update"
                | "manage.currency-payments.index"
                | "manage.discord-role-mappings.destroy"
                | "manage.discord-role-mappings.index"
                | "manage.discord-role-mappings.store"
                | "manage.discord-role-mappings.update"
                | "manage.donation-perks.create"
                | "manage.donation-perks.destroy"
                | "manage.donation-perks.edit"
                | "manage.donation-perks.index"
                | "manage.donation-perks.store"
                | "manage.donation-perks.update"
                | "manage.donations.create"
                | "manage.donations.destroy"
                | "manage.donations.edit"
                | "manage.donations.index"
                | "manage.donations.show"
                | "manage.donations.store"
                | "manage.donations.update"
                | "manage.events.create"
                | "manage.events.destroy"
                | "manage.events.edit"
                | "manage.events.index"
                | "manage.events.store"
                | "manage.events.update"
                | "manage.homes.create"
                | "manage.homes.destroy"
                | "manage.homes.edit"
                | "manage.homes.index"
                | "manage.homes.store"
                | "manage.homes.update"
                | "manage.index"
                | "manage.ip-bans.create"
                | "manage.ip-bans.destroy"
                | "manage.ip-bans.edit"
                | "manage.ip-bans.index"
                | "manage.ip-bans.store"
                | "manage.ip-bans.update"
                | "manage.milestones.create"
                | "manage.milestones.destroy"
                | "manage.milestones.edit"
                | "manage.milestones.index"
                | "manage.milestones.store"
                | "manage.milestones.update"
                | "manage.minecraft.config.create"
                | "manage.minecraft.config.store"
                | "manage.minecraft.warps.create"
                | "manage.minecraft.warps.destroy"
                | "manage.minecraft.warps.edit"
                | "manage.minecraft.warps.index"
                | "manage.minecraft.warps.store"
                | "manage.minecraft.warps.update"
                | "manage.minecraft.worlds.create"
                | "manage.minecraft.worlds.destroy"
                | "manage.minecraft.worlds.edit"
                | "manage.minecraft.worlds.index"
                | "manage.minecraft.worlds.store"
                | "manage.minecraft.worlds.update"
                | "manage.passport-clients.create"
                | "manage.passport-clients.destroy"
                | "manage.passport-clients.edit"
                | "manage.passport-clients.index"
                | "manage.passport-clients.regenerate-secret"
                | "manage.passport-clients.store"
                | "manage.passport-clients.update"
                | "manage.perks.create"
                | "manage.perks.destroy"
                | "manage.perks.edit"
                | "manage.perks.index"
                | "manage.perks.store"
                | "manage.perks.update"
                | "manage.permissions.index"
                | "manage.player-bans.create"
                | "manage.player-bans.destroy"
                | "manage.player-bans.edit"
                | "manage.player-bans.index"
                | "manage.player-bans.store"
                | "manage.player-bans.update"
                | "manage.player-mail.broadcasts.store"
                | "manage.player-mail.create"
                | "manage.player-mail.index"
                | "manage.player-mail.show"
                | "manage.player-mail.store"
                | "manage.players.alias.refresh"
                | "manage.players.audits.index"
                | "manage.players.bans.index"
                | "manage.players.connection-flagged.update"
                | "manage.players.create"
                | "manage.players.edit"
                | "manage.players.homes.index"
                | "manage.players.index"
                | "manage.players.ips.index"
                | "manage.players.sessions.index"
                | "manage.players.show"
                | "manage.players.store"
                | "manage.players.update"
                | "manage.players.warnings.index"
                | "manage.products.create"
                | "manage.products.edit"
                | "manage.products.index"
                | "manage.products.store"
                | "manage.products.update"
                | "manage.purchases.index"
                | "manage.purchases.revoke"
                | "manage.roles.accounts.index"
                | "manage.roles.create"
                | "manage.roles.destroy"
                | "manage.roles.edit"
                | "manage.roles.index"
                | "manage.roles.permissions.index"
                | "manage.roles.permissions.update"
                | "manage.roles.store"
                | "manage.roles.update"
                | "manage.server-tokens.create"
                | "manage.server-tokens.destroy"
                | "manage.server-tokens.edit"
                | "manage.server-tokens.index"
                | "manage.server-tokens.store"
                | "manage.server-tokens.update"
                | "manage.servers.create"
                | "manage.servers.destroy"
                | "manage.servers.edit"
                | "manage.servers.index"
                | "manage.servers.store"
                | "manage.servers.update"
                | "manage.shop-items.create"
                | "manage.shop-items.edit"
                | "manage.shop-items.index"
                | "manage.shop-items.store"
                | "manage.shop-items.update"
                | "manage.trophies.accounts.search"
                | "manage.trophies.create"
                | "manage.trophies.destroy"
                | "manage.trophies.edit"
                | "manage.trophies.index"
                | "manage.trophies.store"
                | "manage.trophies.update"
                | "manage.warnings.create"
                | "manage.warnings.destroy"
                | "manage.warnings.edit"
                | "manage.warnings.index"
                | "manage.warnings.store"
                | "manage.warnings.update"
                | "review.ban-appeals.index"
                | "review.ban-appeals.show"
                | "review.ban-appeals.update"
                | "review.builder-ranks.approve"
                | "review.builder-ranks.deny"
                | "review.builder-ranks.discussion-messages"
                | "review.builder-ranks.index"
                | "review.builder-ranks.show"
                | "review.index"
                | "review.player-reports.assignable-accounts.search"
                | "review.player-reports.assignees.self"
                | "review.player-reports.assignees.update"
                | "review.player-reports.attachments.download"
                | "review.player-reports.attachments.preview"
                | "review.player-reports.complete"
                | "review.player-reports.destroy"
                | "review.player-reports.index"
                | "review.player-reports.show"
                | "review.player-reports.visibility.update"
                | "review.security-alerts.assign-self"
                | "review.security-alerts.close"
                | "review.security-alerts.index"
                | "review.security-alerts.investigate"
                | "review.security-alerts.notes.destroy"
                | "review.security-alerts.notes.store"
                | "review.security-alerts.reopen"
                | "review.security-alerts.show"
                | "review.security-alerts.unassign"
                | "review.staff-applications.approve"
                | "review.staff-applications.deny"
                | "review.staff-applications.discussion-messages"
                | "review.staff-applications.index"
                | "review.staff-applications.show"
                | "auditing.activity.audit.show"
                | "auditing.activity.index"
                | "auditing.background-jobs.jobs"
                | "auditing.background-jobs.overview"
                | "auditing.background-jobs.retry"
                | "auditing.background-jobs.retry-many"
                | "auditing.background-jobs.runs"
                | "auditing.background-jobs.scheduled-tasks"
                | "auditing.background-jobs.scheduled-tasks.queue"
                | "auditing.background-jobs.show"
                | "auditing.command-executions.index"
                | "auditing.index"
                | "auditing.item-content-audits.index"
                | "auditing.op-elevations.index"
                | "auditing.op-elevations.show"
                | "analyze.command-usage"
                | "analyze.index"
                | "analyze.monetization"
                | "analyze.new-players"
                | "analyze.player-retention"
                | "analyze.server"
                | "analyze.worlds-and-warps";
            export type RoutesWebFront =
                | "front.home"
                | "front.instagram.image"
                | "front.connect"
                | "front.maps"
                | "front.vote"
                | "front.leaderboards"
                | "front.profile.show"
                | "report"
                | "report.submit"
                | "front.contact"
                | "front.contact.submit"
                | "front.donate"
                | "front.shop"
                | "front.shop.buy"
                | "front.shop.checkout"
                | "front.shop.success"
                | "front.donations.checkout"
                | "front.donate.success"
                | "front.rank-up"
                | "front.rank-up.submit"
                | "front.rank-up.status"
                | "front.staff-apply"
                | "front.staff-apply.submit"
                | "front.staff-apply.status"
                | "front.appeal"
                | "front.appeal.search"
                | "front.appeal.form"
                | "front.appeal.form.submit"
                | "front.appeal.form.prefilled"
                | "front.appeal.show"
                | "front.banlist"
                | "front.bans.details"
                | "front.appeal.create"
                | "front.appeal.submit"
                | "front.login"
                | "front.login.submit"
                | "front.oidc.reauth"
                | "front.oidc.reauth.submit"
                | "front.logout"
                | "front.password.confirm"
                | "front.password.confirm.submit"
                | "front.login.mfa"
                | "front.login.mfa.submit"
                | "front.login.mfa-recover"
                | "front.login.mfa-recover.submit"
                | "front.password-reset.create"
                | "front.password-reset.store"
                | "front.password-reset.edit"
                | "front.password-reset.update"
                | "front.register"
                | "front.register.submit"
                | "front.activate"
                | "front.activate.verify"
                | "front.activate.resend"
                | "front.account.settings"
                | "front.account.profile"
                | "front.account.donations"
                | "front.account.records"
                | "front.account.games"
                | "front.account.mail"
                | "front.account.mail.create"
                | "front.account.mail.sent"
                | "front.account.mail.sent.show"
                | "front.account.mail.store"
                | "front.account.mail.recipient"
                | "front.account.mail.show"
                | "front.account.mail.read"
                | "front.account.mail.unread"
                | "front.account.mail.reply"
                | "front.account.games.delete"
                | "front.account.settings.discord"
                | "front.account.settings.discord.connect"
                | "front.account.settings.discord.callback"
                | "front.account.settings.discord.unlink"
                | "front.account.settings.discord.sync"
                | "front.account.settings.username"
                | "front.account.settings.username.store"
                | "front.account.settings.password"
                | "front.account.settings.password.store"
                | "front.account.settings.email"
                | "front.account.settings.email.verify"
                | "front.account.settings.email.update"
                | "front.account.settings.mfa"
                | "front.account.settings.mfa.start"
                | "front.account.settings.mfa.setup"
                | "front.account.settings.mfa.finish"
                | "front.account.settings.mfa.disable"
                | "front.account.settings.mfa.disable.confirm"
                | "front.account.settings.mfa.reset-backup"
                | "front.account.settings.mfa.reset-backup.confirm"
                | "front.account.settings.delete"
                | "front.account.settings.delete.confirm"
                | "front.account.settings.billing"
                | "front.account.settings.social"
                | "front.account.settings.social.friend.remove"
                | "front.account.settings.social.request.accept"
                | "front.account.settings.social.request.decline"
                | "front.account.settings.social.request.cancel"
                | "front.account.settings.social.unblock";
            export type RoutesWebRedirects =
                | "terms"
                | "privacy"
                | "wiki"
                | "portal"
                | "rules"
                | "ranks"
                | "staff"
                | "vote"
                | "map-archive";
        }
    }
}
declare namespace Illuminate {
    export type CursorPaginator<TKey, TValue> = {
        data: TKey extends string ? Record<TKey, TValue> : TValue[];
        links: {
            url: string | null;
            label: string;
            active: boolean;
        }[];
        meta: {
            path: string;
            per_page: number;
            next_cursor: string | null;
            next_page_url: string | null;
            prev_cursor: string | null;
            prev_page_url: string | null;
        };
    };
    export type CursorPaginatorInterface<TKey, TValue> =
        Illuminate.CursorPaginator<TKey, TValue>;
    export type LengthAwarePaginator<TKey, TValue> = {
        data: TKey extends string ? Record<TKey, TValue> : TValue[];
        links: {
            url: string | null;
            label: string;
            active: boolean;
        }[];
        meta: {
            total: number;
            current_page: number;
            first_page_url: string;
            from: number | null;
            last_page: number;
            last_page_url: string;
            next_page_url: string | null;
            path: string;
            per_page: number;
            prev_page_url: string | null;
            to: number | null;
        };
    };
    export type LengthAwarePaginatorInterface<TKey, TValue> =
        Illuminate.LengthAwarePaginator<TKey, TValue>;
}
declare namespace Spatie {
    export namespace LaravelData {
        export type CursorPaginatedDataCollection<TKey, TValue> =
            Illuminate.CursorPaginator<TKey, TValue>;
        export type PaginatedDataCollection<TKey, TValue> =
            Illuminate.LengthAwarePaginator<TKey, TValue>;
    }
}
