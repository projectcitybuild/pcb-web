<?php

use App\Core\Domains\Discord\DiscordWebhook;
use App\Core\Domains\Discord\Jobs\SyncDiscordRoleJob;
use App\Core\Domains\Idempotency\Http\HttpEventIdempotency;
use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\Scheduling\Jobs\RunScheduledTask;
use App\Core\Domains\Scheduling\ScheduleRegistry;
use App\Domains\Activation\UseCases\ActivateUnverifiedAccount;
use App\Domains\Bans\Services\PlayerBanService;
use App\Domains\Bans\Services\ServerBanStateService;
use App\Domains\BuilderRankApplications\UseCases\ApproveBuildRankApplication;
use App\Domains\BuilderRankApplications\UseCases\DenyBuildRankApplication;
use App\Domains\Commands\Services\CommandExecutionIngestionService;
use App\Domains\HoneyPot\Rules\HoneyPotRule;
use App\Domains\Login\UseCases\LoginAccount;
use App\Domains\MinecraftStats\Services\PlayerStatsService;
use App\Domains\MinecraftStats\UseCases\CreatePlayerStatsBatchJob;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\PermissionsServiceProvider;
use App\Domains\ReviewDiscussions\Services\ReviewDiscussionIngestionService;
use App\Domains\ReviewDiscussions\Services\ReviewDiscussionService;
use App\Domains\SecurityAlerts\UseCases\CloseSecurityAlert;
use App\Domains\SecurityAlerts\UseCases\MarkSecurityAlertInvestigating;
use App\Domains\SecurityAlerts\UseCases\ReopenSecurityAlert;
use App\Domains\Shop\UseCases\SaveProduct;
use App\Domains\StaffApplications\UseCases\ApproveStaffApplication;
use App\Domains\StaffApplications\UseCases\DenyStaffApplication;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Finder\SplFileInfo;

/*
 * The `ignoring` lists are existing exceptions. Remove a class once it follows the rule, and do not add new ones.
 */

arch('core code does not depend on domains')
    ->expect('App\Core')
    ->not->toUse('App\Domains')
    ->ignoring([
        RunScheduledTask::class,
        ScheduleRegistry::class,
        SyncDiscordRoleJob::class,
    ]);

arch('core code does not depend on the HTTP layer')
    ->expect('App\Core')
    ->not->toUse('App\Http')
    ->ignoring('App\Core\Support\Passport');

arch('domains depend on nothing in the HTTP layer except route names')
    ->expect('App\Domains')
    ->not->toUse('App\Http')
    ->ignoring([
        'App\Http\Routes',
        CreatePlayerStatsBatchJob::class,
        LoginAccount::class,
        PermissionsServiceProvider::class,
    ]);

arch('core and domain code throws domain exceptions instead of HTTP errors')
    ->expect(['App\Core', 'App\Domains'])
    ->not->toUse([
        'abort',
        'abort_if',
        'abort_unless',
        'Symfony\Component\HttpKernel\Exception',
        ValidationException::class,
    ])
    ->ignoring([
        // These exist to answer HTTP requests
        AuthorizesPermissions::class,
        HoneyPotRule::class,
        HttpEventIdempotency::class,

        ActivateUnverifiedAccount::class,
        ApproveBuildRankApplication::class,
        ApproveStaffApplication::class,
        CloseSecurityAlert::class,
        CommandExecutionIngestionService::class,
        DenyBuildRankApplication::class,
        DenyStaffApplication::class,
        DiscordWebhook::class,
        MarkSecurityAlertInvestigating::class,
        MinecraftUUID::class,
        PlayerBanService::class,
        PlayerStatsService::class,
        ReopenSecurityAlert::class,
        ReviewDiscussionIngestionService::class,
        ReviewDiscussionService::class,
        SaveProduct::class,
        ServerBanStateService::class,
    ]);

/*
 * Writes with side effects that every caller must trigger. PHP cannot restrict who writes to a model, so this looks
 * for the write in the source instead.
 */
it('makes guarded writes only in the classes that own them', function (string $pattern, array $owners) {
    $writers = collect(File::allFiles(app_path()))
        ->filter(fn (SplFileInfo $file): bool => preg_match($pattern, $file->getContents()) === 1)
        ->map(fn (SplFileInfo $file): string => $file->getRelativePathname())
        ->sort()
        ->values()
        ->all();

    expect($writers)->toBe($owners);
})->with([
    'server ban state' => [
        "/'server_ban_states'/",
        ['Domains/Bans/Services/ServerBanStateService.php'],
    ],
    'ending a ban' => [
        "/'unbanned_at' => (?!'datetime')(?!\[)/",
        ['Domains/Bans/Services/IPBanService.php', 'Domains/Bans/Services/PlayerBanService.php'],
    ],
    'the account of a player' => [
        '/[pP]layer->account_id = |[pP]layer->account\(\)->(associate|dissociate|disassociate)\(/',
        ['Domains/Players/UseCases/ChangePlayerAccount.php'],
    ],
    'the roles of an account' => [
        "/->audit(Sync|Attach|Detach)\w*\(\s*'roles'|roles\(\)->(sync|attach|detach|toggle)/",
        [
            'Domains/BuilderRankApplications/UseCases/ApproveBuildRankApplication.php',
            'Domains/Donations/UseCases/ExpireDonorPerks.php',
            'Domains/Donations/UseCases/ProcessDonation.php',
            'Http/Controllers/Admin/Manage/Accounts/AccountRoleController.php',
        ],
    ],
]);
