<?php

use App\AppServiceProvider;
use App\Core\Domains\Auditing\AuditingServiceProvider;
use App\Core\Domains\Discord\DiscordServiceProvider;
use App\Core\Domains\MinecraftUUID\MinecraftUUIDServiceProvider;
use App\Core\Domains\Payment\PaymentServiceProvider;
use App\Core\Support\Cashier\CashierServiceProvider;
use App\Core\Support\Laravel\LaravelServiceProvider;
use App\Core\Support\Passport\PassportServiceProvider;
use App\Core\Support\Telescope\TelescopeServiceProvider;
use App\Domains\Activation\ActivationServiceProvider;
use App\Domains\BackgroundJobs\BackgroundJobsServiceProvider;
use App\Domains\Backup\BackupServiceProvider;
use App\Domains\Bans\BansServiceProvider;
use App\Domains\BuilderRankApplications\BuilderRankApplicationsServiceProvider;
use App\Domains\Captcha\CaptchaServiceProvider;
use App\Domains\Currency\CurrencyServiceProvider;
use App\Domains\Docs\DocsServiceProvider;
use App\Domains\Donations\DonationServiceProvider;
use App\Domains\Entitlements\EntitlementsServiceProvider;
use App\Domains\HealthCheck\HealthCheckServiceProvider;
use App\Domains\Instagram\InstagramServiceProvider;
use App\Domains\ItemContentModeration\ItemContentModerationServiceProvider;
use App\Domains\Mfa\MfaServiceProvider;
use App\Domains\MinecraftEventBus\MinecraftEventBusServiceProvider;
use App\Domains\MinecraftStats\MinecraftStatsServiceProvider;
use App\Domains\Permissions\PermissionsServiceProvider;
use App\Domains\PlayerMail\PlayerMailServiceProvider;
use App\Domains\Players\PlayerServiceProvider;
use App\Domains\SecurityAlerts\SecurityAlertsServiceProvider;
use App\Domains\Shop\ShopServiceProvider;
use App\Domains\Sitemap\SitemapServiceProvider;
use App\Domains\StaffApplications\StaffApplicationsServiceProvider;
use App\Providers\TypeScriptTransformerServiceProvider;

return [
    AppServiceProvider::class,
    AuditingServiceProvider::class,
    DiscordServiceProvider::class,
    MinecraftUUIDServiceProvider::class,
    PaymentServiceProvider::class,
    CashierServiceProvider::class,
    LaravelServiceProvider::class,
    PassportServiceProvider::class,
    TelescopeServiceProvider::class,
    ActivationServiceProvider::class,
    BackgroundJobsServiceProvider::class,
    BackupServiceProvider::class,
    BansServiceProvider::class,
    BuilderRankApplicationsServiceProvider::class,
    CaptchaServiceProvider::class,
    CurrencyServiceProvider::class,
    DocsServiceProvider::class,
    DonationServiceProvider::class,
    EntitlementsServiceProvider::class,
    HealthCheckServiceProvider::class,
    InstagramServiceProvider::class,
    ItemContentModerationServiceProvider::class,
    MfaServiceProvider::class,
    MinecraftEventBusServiceProvider::class,
    MinecraftStatsServiceProvider::class,
    PermissionsServiceProvider::class,
    PlayerMailServiceProvider::class,
    PlayerServiceProvider::class,
    SecurityAlertsServiceProvider::class,
    ShopServiceProvider::class,
    SitemapServiceProvider::class,
    StaffApplicationsServiceProvider::class,
    TypeScriptTransformerServiceProvider::class,
];
