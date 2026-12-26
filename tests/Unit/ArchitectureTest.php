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
use App\Http\Data\Admin\AdminSharedPagePropsData;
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

arch('models do not depend on the HTTP layer')
    ->expect('App\Models')
    ->not->toUse('App\Http');

arch('review discussions do not depend on the domains that are discussed')
    ->expect('App\Domains\ReviewDiscussions')
    ->not->toUse([
        'App\Domains\MinecraftBuilderRankApplications',
        'App\Domains\StaffApplications',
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
        "/'minecraft_server_ban_states'/",
        ['Domains/MinecraftBans/Services/ServerBanStateService.php'],
    ],
    'ending a ban' => [
        "/'unbanned_at' => (?!'datetime')(?!\[)/",
        ['Domains/MinecraftBans/Services/IPBanService.php', 'Domains/MinecraftBans/Services/PlayerBanService.php'],
    ],
    'the account of a player' => [
        '/[pP]layer->account_id = |[pP]layer->account\(\)->(associate|dissociate|disassociate)\(/',
        ['Domains/MinecraftPlayers/UseCases/ChangePlayerAccount.php'],
    ],
    'the roles of an account' => [
        "/->audit(Sync|Attach|Detach)\w*\(\s*'roles'|roles\(\)->(sync|attach|detach|toggle)/",
        ['Domains/Entitlements/UseCases/ChangeAccountRoles.php'],
    ],
]);

it('gives no page prop the name of a shared prop, which would replace the shared value', function () {
    $propertyNames = fn (string $class): array => array_map(
        fn (ReflectionProperty $property): string => $property->getName(),
        (new ReflectionClass($class))->getProperties(ReflectionProperty::IS_PUBLIC),
    );
    $sharedNames = $propertyNames(AdminSharedPagePropsData::class);
    $pageClasses = array_map(
        fn (SplFileInfo $file): string => 'App\\Http\\Data\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname()),
        array_values(array_filter(
            File::allFiles(app_path('Http/Data')),
            fn (SplFileInfo $file): bool => str_ends_with($file->getFilename(), 'PageData.php'),
        )),
    );

    expect($pageClasses)->not->toBeEmpty();
    foreach ($pageClasses as $pageClass) {
        expect(array_intersect($propertyNames($pageClass), $sharedNames))->toBe([], $pageClass);
    }
});
