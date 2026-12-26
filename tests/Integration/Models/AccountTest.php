<?php

namespace Tests\Integration\Models;

use App\Models\Account;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use App\Models\Role;
use Exception;
use Illuminate\Support\Facades\Hash;

it('identifies an account with an administrator role as an admin', function () {
    $account = Account::factory()->create();
    $account->roles()->attach(Role::factory()->administrator()->create());

    expect($account->isAdmin())->toBeTrue();
});

it('does not identify an account with only non-admin roles as an admin', function () {
    $account = Account::factory()->create();
    $account->roles()->attach(Role::factory()->staff()->create());

    expect($account->isAdmin())->toBeFalse();
});

it('identifies an account with a staff role as staff', function () {
    $account = Account::factory()->create();
    $account->roles()->attach(Role::factory()->staff()->create());

    expect($account->isStaff())->toBeTrue();
});

it('does not identify an account with only non-staff roles as staff', function () {
    $account = Account::factory()->create();
    $account->roles()->attach(Role::factory()->donor()->create());

    expect($account->isStaff())->toBeFalse();
});

it('lists bans of every linked Minecraft player but not of other accounts', function () {
    $account = Account::factory()->create();
    $firstBan = GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory()->for($account))->bannedByConsole()->create();
    $secondBan = GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory()->for($account))->bannedByConsole()->create();
    GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory()->for(Account::factory()))->bannedByConsole()->create();

    expect($account->gamePlayerBans()->pluck('minecraft_player_bans.id')->sort()->values()->all())
        ->toBe([$firstBan->id, $secondBan->id]);
});

it('stores a new password as a hash', function () {
    $account = Account::factory()->create();

    $account->updatePassword('new-secure-password');

    $storedPassword = $account->fresh()->password;
    expect($storedPassword)->not->toBe('new-secure-password')
        ->and(Hash::check('new-secure-password', $storedPassword))->toBeTrue();
});

it('refuses to set an empty password', function () {
    $account = Account::factory()->passwordHashed('old-password')->create();

    expect(fn () => $account->updatePassword(''))->toThrow(Exception::class, 'New password cannot be empty')
        ->and(Hash::check('old-password', $account->fresh()->password))->toBeTrue();
});

it('releases only the OIDC claims of the requested scopes', function () {
    config()->set('oidc-server.scopes', [
        'openid' => ['claims' => ['sub']],
        'profile' => ['claims' => ['name', 'nickname', 'preferred_username', 'picture']],
        'email' => ['claims' => ['email', 'email_verified']],
    ]);
    $account = new Account;
    $account->setAttribute($account->getAuthIdentifierName(), 1234);
    $account->email = 'player@example.com';
    $account->username = 'ExamplePlayer';

    $claims = $account->getOidcClaims(['openid', 'profile', 'email']);

    expect($claims)->toBe([
        'sub' => '1234',
        'name' => 'ExamplePlayer',
        'nickname' => 'ExamplePlayer',
        'preferred_username' => 'ExamplePlayer',
        'email' => 'player@example.com',
    ]);
});

it('keeps the OIDC subject stable when the email and username change', function () {
    $account = new Account;
    $account->setAttribute($account->getAuthIdentifierName(), 1234);
    $account->email = 'player@example.com';
    $account->username = 'ExamplePlayer';

    $account->email = 'updated@example.com';
    $account->username = 'RenamedPlayer';

    expect($account->getOidcSubject())->toBe('1234');
});
