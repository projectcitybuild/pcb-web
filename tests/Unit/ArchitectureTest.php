<?php

use App\Core\Domains\Discord\Jobs\SyncDiscordRoleJob;
use App\Core\Domains\Idempotency\Http\HttpEventIdempotency;
use App\Core\Domains\Scheduling\Jobs\RunScheduledTask;
use App\Domains\Docs\ConflictExceptionToResponseExtension;
use App\Domains\HoneyPot\Rules\HoneyPotRule;
use App\Domains\Login\UseCases\LoginAccount;
use App\Domains\MinecraftStats\UseCases\CreatePlayerStatsBatchJob;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\PermissionsServiceProvider;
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
        // These exist to answer HTTP requests, or to document the answers
        AuthorizesPermissions::class,
        ConflictExceptionToResponseExtension::class,
        HoneyPotRule::class,
        HttpEventIdempotency::class,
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
        ['Domains/Entitlements/UseCases/ChangeAccountRoles.php'],
    ],
]);
