<?php

use App\AppServiceProvider;
use App\Core\Domains\Discord\DiscordServiceProvider;
use App\Core\Domains\Idempotency\IdempotencyServiceProvider;
use App\Core\Domains\MinecraftUUID\MinecraftUUIDServiceProvider;
use App\Core\Domains\Payment\PaymentServiceProvider;
use App\Core\Support\Cashier\CashierServiceProvider;
use App\Core\Support\Laravel\LaravelServiceProvider;
use App\Core\Support\Passport\PassportServiceProvider;
use App\Core\Support\Telescope\TelescopeServiceProvider;
use App\Domains\AccountDeletion\AccountDeletionServiceProvider;
use App\Domains\Activation\ActivationServiceProvider;
use App\Domains\BackgroundJobs\BackgroundJobsServiceProvider;
use App\Domains\Backup\BackupServiceProvider;
use App\Domains\Captcha\CaptchaServiceProvider;
use App\Domains\Currency\CurrencyServiceProvider;
use App\Domains\Docs\DocsServiceProvider;
use App\Domains\Donations\DonationServiceProvider;
use App\Domains\Entitlements\EntitlementsServiceProvider;
use App\Domains\HealthCheck\HealthCheckServiceProvider;
use App\Domains\Instagram\InstagramServiceProvider;
use App\Domains\Mfa\MfaServiceProvider;
use App\Domains\Milestones\MilestonesServiceProvider;
use App\Domains\MinecraftBans\MinecraftBansServiceProvider;
use App\Domains\MinecraftBuilderRankApplications\MinecraftBuilderRankApplicationsServiceProvider;
use App\Domains\MinecraftEventBus\MinecraftEventBusServiceProvider;
use App\Domains\MinecraftItemContentModeration\MinecraftItemContentModerationServiceProvider;
use App\Domains\MinecraftPlayerMail\MinecraftPlayerMailServiceProvider;
use App\Domains\MinecraftPlayers\MinecraftPlayersServiceProvider;
use App\Domains\MinecraftStats\MinecraftStatsServiceProvider;
use App\Domains\Permissions\PermissionsServiceProvider;
use App\Domains\SecurityAlerts\SecurityAlertsServiceProvider;
use App\Domains\Shop\ShopServiceProvider;
use App\Domains\Sitemap\SitemapServiceProvider;
use App\Domains\StaffApplications\StaffApplicationsServiceProvider;
use App\Providers\TypeScriptTransformerServiceProvider;

return [
    AppServiceProvider::class,
    DiscordServiceProvider::class,
    IdempotencyServiceProvider::class,
    MinecraftUUIDServiceProvider::class,
    PaymentServiceProvider::class,
    CashierServiceProvider::class,
    LaravelServiceProvider::class,
    PassportServiceProvider::class,
    TelescopeServiceProvider::class,
    AccountDeletionServiceProvider::class,
    ActivationServiceProvider::class,
    BackgroundJobsServiceProvider::class,
    BackupServiceProvider::class,
    MinecraftBansServiceProvider::class,
    MinecraftBuilderRankApplicationsServiceProvider::class,
    CaptchaServiceProvider::class,
    CurrencyServiceProvider::class,
    DocsServiceProvider::class,
    DonationServiceProvider::class,
    EntitlementsServiceProvider::class,
    HealthCheckServiceProvider::class,
    InstagramServiceProvider::class,
    MinecraftItemContentModerationServiceProvider::class,
    MfaServiceProvider::class,
    MilestonesServiceProvider::class,
    MinecraftEventBusServiceProvider::class,
    MinecraftStatsServiceProvider::class,
    PermissionsServiceProvider::class,
    MinecraftPlayerMailServiceProvider::class,
    MinecraftPlayersServiceProvider::class,
    SecurityAlertsServiceProvider::class,
    ShopServiceProvider::class,
    SitemapServiceProvider::class,
    StaffApplicationsServiceProvider::class,
    TypeScriptTransformerServiceProvider::class,
];
