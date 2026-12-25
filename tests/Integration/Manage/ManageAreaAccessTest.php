<?php

use App\Http\Routes\RoutesWebAdmin;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\Badge;
use App\Models\MinecraftPlayer;
use App\Models\Role;
use App\Models\Server;
use App\Models\ServerToken;

/**
 * Every manage page shares the area middleware, so one request per page proves the page sits behind it.
 *
 * @return array<string, array{0: Closure(): string}>
 */
function managePagesBehindAreaMiddleware(): array
{
    return [
        'account list' => [fn () => route(RoutesWebAdmin::MANAGE_ACCOUNTS_INDEX)],
        'account page' => [fn () => route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, Account::factory()->create())],
        'account badges' => [fn () => route(RoutesWebAdmin::MANAGE_ACCOUNTS_BADGES_INDEX, Account::factory()->create())],
        'account roles' => [fn () => route(RoutesWebAdmin::MANAGE_ACCOUNTS_ROLES_INDEX, Account::factory()->create())],
        'account player link' => [fn () => route(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYERS_CREATE, Account::factory()->create())],
        'account ban appeals' => [fn () => route(RoutesWebAdmin::MANAGE_ACCOUNTS_BAN_APPEALS_INDEX, Account::factory()->create())],
        'account builder ranks' => [fn () => route(RoutesWebAdmin::MANAGE_ACCOUNTS_BUILDER_RANKS_INDEX, Account::factory()->create())],
        'player list' => [fn () => route(RoutesWebAdmin::MANAGE_PLAYERS_INDEX)],
        'player page' => [fn () => route(RoutesWebAdmin::MANAGE_PLAYERS_SHOW, MinecraftPlayer::factory()->create())],
        'player ips' => [fn () => route(RoutesWebAdmin::MANAGE_PLAYERS_IPS_INDEX, MinecraftPlayer::factory()->create())],
        'player bans' => [fn () => route(RoutesWebAdmin::MANAGE_PLAYERS_BANS_INDEX, MinecraftPlayer::factory()->create())],
        'player warnings' => [fn () => route(RoutesWebAdmin::MANAGE_PLAYERS_WARNINGS_INDEX, MinecraftPlayer::factory()->create())],
        'player homes' => [fn () => route(RoutesWebAdmin::MANAGE_PLAYERS_HOMES_INDEX, MinecraftPlayer::factory()->create())],
        'role list' => [fn () => route(RoutesWebAdmin::MANAGE_ROLES_INDEX)],
        'role members' => [fn () => route(RoutesWebAdmin::MANAGE_ROLES_ACCOUNTS_INDEX, Role::factory()->create())],
        'role permissions' => [fn () => route(RoutesWebAdmin::MANAGE_ROLES_PERMISSIONS_INDEX, Role::factory()->create())],
        'permission list' => [fn () => route(RoutesWebAdmin::MANAGE_PERMISSIONS_INDEX)],
        'discord role mappings' => [fn () => route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_INDEX)],
        'badge list' => [fn () => route(RoutesWebAdmin::MANAGE_BADGES_INDEX)],
        'trophy list' => [fn () => route(RoutesWebAdmin::MANAGE_TROPHIES_INDEX)],
        'milestone list' => [fn () => route(RoutesWebAdmin::MANAGE_MILESTONES_INDEX)],
        'event list' => [fn () => route(RoutesWebAdmin::MANAGE_EVENTS_INDEX)],
        'badge holders' => [fn () => route(RoutesWebAdmin::MANAGE_BADGES_ACCOUNTS, Badge::factory()->create())],
        'cosmetic list' => [fn () => route(RoutesWebAdmin::MANAGE_COSMETICS_INDEX)],
        'perk list' => [fn () => route(RoutesWebAdmin::MANAGE_PERKS_INDEX)],
        'product list' => [fn () => route(RoutesWebAdmin::MANAGE_PRODUCTS_INDEX)],
        'purchase list' => [fn () => route(RoutesWebAdmin::MANAGE_PURCHASES_INDEX)],
        'server list' => [fn () => route(RoutesWebAdmin::MANAGE_SERVERS_INDEX)],
        'server edit' => [fn () => route(RoutesWebAdmin::MANAGE_SERVERS_EDIT, Server::factory()->create())],
        'server tokens' => [fn () => route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_INDEX)],
        'server token edit' => [fn () => route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_EDIT, ServerToken::factory()->create())],
        'remote config' => [fn () => route(RoutesWebAdmin::MANAGE_MINECRAFT_CONFIG_CREATE)],
        'passport clients' => [fn () => route(RoutesWebAdmin::MANAGE_PASSPORT_CLIENTS_INDEX)],
    ];
}

it('redirects guests to the login page', function (Closure $url) {
    $this->get($url())
        ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN->value);
})->with(managePagesBehindAreaMiddleware());

it('forbids signed-in players without a staff role', function (Closure $url) {
    $player = Account::factory()->hasFinishedTotp()->create();

    $this->actingAs($player)
        ->get($url())
        ->assertForbidden();
})->with(managePagesBehindAreaMiddleware());
