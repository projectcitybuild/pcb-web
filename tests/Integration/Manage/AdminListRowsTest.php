<?php

use App\Domains\Permissions\WebManagePermission;
use App\Domains\Permissions\WebReviewPermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\Badge;
use App\Models\BanAppeal;
use App\Models\BuilderRankApplication;
use App\Models\Cosmetic;
use App\Models\Donation;
use App\Models\DonationPerk;
use App\Models\Event;
use App\Models\GameIPBan;
use App\Models\GamePlayerBan;
use App\Models\Milestone;
use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftWarp;
use App\Models\MinecraftWorld;
use App\Models\Payment;
use App\Models\Perk;
use App\Models\PlayerWarning;
use App\Models\Role;
use App\Models\ShopItem;
use App\Models\ShopPurchase;
use App\Models\StaffApplication;
use App\Models\StripeProduct;
use App\Models\Trophy;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('sends the same rows with the page as when more rows are requested', function (
    WebManagePermission|WebReviewPermission $permission,
    RoutesWebAdmin $route,
    string $component,
    string $prop,
    Closure $createRow,
    bool $isListOfRowMembers = false,
) {
    config(['inertia.ssr.enabled' => false]);
    $this->actingAs($this->createStaffAccountWithPermissions([$permission->value]));
    $row = $createRow();
    $url = route($route, $isListOfRowMembers ? $row : []);

    $list = $this->getJson($url)->assertOk()->json();
    $version = $this->withHeader('X-Inertia', 'true')->get($url)->headers->get('X-Inertia-Version');
    $page = $this->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Version' => $version,
        'X-Inertia-Partial-Component' => $component,
        'X-Inertia-Partial-Data' => $prop,
    ])->get($url)->assertOk();

    expect($list['data'])->not->toBeEmpty()
        ->and($page->json("props.{$prop}.data"))->toEqual($list['data']);
})->with([
    'donations' => [WebManagePermission::DONATIONS_VIEW, RoutesWebAdmin::MANAGE_DONATIONS_INDEX, 'Donations/DonationList', 'donations', fn () => Donation::factory()->create()],
    'donation perks' => [WebManagePermission::DONATIONS_VIEW, RoutesWebAdmin::MANAGE_DONATION_PERKS_INDEX, 'DonationPerks/DonationPerkList', 'perks', fn () => DonationPerk::factory()->for(Account::factory())->for(Donation::factory())->create()],
    'player bans' => [WebManagePermission::UUID_BANS_VIEW, RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX, 'PlayerBans/PlayerBanList', 'bans', fn () => GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory()->create())->create()],
    'IP bans' => [WebManagePermission::IP_BANS_VIEW, RoutesWebAdmin::MANAGE_IP_BANS_INDEX, 'IPBans/IPBanList', 'bans', fn () => GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->create()],
    'homes' => [WebManagePermission::HOMES_VIEW, RoutesWebAdmin::MANAGE_HOMES_INDEX, 'Homes/HomeList', 'homes', fn () => MinecraftHome::factory()->for(MinecraftPlayer::factory(), 'player')->create()],
    'warps' => [WebManagePermission::WARPS_VIEW, RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_INDEX, 'Warps/WarpList', 'warps', fn () => MinecraftWarp::factory()->create()],
    'worlds' => [WebManagePermission::WORLDS_VIEW, RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_INDEX, 'Worlds/WorldList', 'worlds', fn () => MinecraftWorld::factory()->create()],
    'badges' => [WebManagePermission::BADGES_VIEW, RoutesWebAdmin::MANAGE_BADGES_INDEX, 'Badges/BadgeList', 'badges', fn () => Badge::factory()->create()],
    'trophies' => [WebManagePermission::TROPHIES_VIEW, RoutesWebAdmin::MANAGE_TROPHIES_INDEX, 'Trophies/TrophyList', 'trophies', fn () => Trophy::factory()->create()],
    'milestones' => [WebManagePermission::MILESTONES_VIEW, RoutesWebAdmin::MANAGE_MILESTONES_INDEX, 'Milestones/MilestoneList', 'milestones', fn () => Milestone::factory()->create()],
    'events' => [WebManagePermission::EVENTS_VIEW, RoutesWebAdmin::MANAGE_EVENTS_INDEX, 'Events/EventList', 'events', fn () => Event::factory()->create()],
    'badge holders' => [WebManagePermission::BADGES_VIEW, RoutesWebAdmin::MANAGE_BADGES_ACCOUNTS, 'Badges/BadgeAccountList', 'accounts', fn () => Badge::factory()->hasAttached(Account::factory())->create(), true],
    'role members' => [WebManagePermission::ROLES_VIEW, RoutesWebAdmin::MANAGE_ROLES_ACCOUNTS_INDEX, 'Roles/RoleAccountList', 'accounts', fn () => Role::factory()->hasAttached(Account::factory())->create(), true],
    'warnings' => [WebManagePermission::WARNINGS_VIEW, RoutesWebAdmin::MANAGE_WARNINGS_INDEX, 'Warnings/WarningList', 'warnings', fn () => PlayerWarning::factory()->warnedPlayer(MinecraftPlayer::factory())->warnedBy(MinecraftPlayer::factory())->create()],
    'players' => [WebManagePermission::PLAYERS_VIEW, RoutesWebAdmin::MANAGE_PLAYERS_INDEX, 'Players/PlayerList', 'players', fn () => MinecraftPlayer::factory()->create()],
    'accounts' => [WebManagePermission::ACCOUNTS_VIEW, RoutesWebAdmin::MANAGE_ACCOUNTS_INDEX, 'Accounts/AccountList', 'accounts', fn () => Account::factory()->create()],
    'cosmetics' => [WebManagePermission::SHOP_VIEW, RoutesWebAdmin::MANAGE_COSMETICS_INDEX, 'Cosmetics/CosmeticList', 'cosmetics', fn () => Cosmetic::factory()->published()->create()],
    'shop perks' => [WebManagePermission::SHOP_VIEW, RoutesWebAdmin::MANAGE_PERKS_INDEX, 'Perks/PerkList', 'perks', fn () => Perk::factory()->create()],
    'products' => [WebManagePermission::SHOP_VIEW, RoutesWebAdmin::MANAGE_PRODUCTS_INDEX, 'Products/ProductList', 'products', fn () => StripeProduct::factory()->currencyPack()->create()],
    'shop items' => [WebManagePermission::SHOP_VIEW, RoutesWebAdmin::MANAGE_SHOP_ITEMS_INDEX, 'ShopItems/ShopItemList', 'items', fn () => ShopItem::factory()->create()],
    'purchases' => [WebManagePermission::SHOP_VIEW, RoutesWebAdmin::MANAGE_PURCHASES_INDEX, 'Purchases/PurchaseList', 'purchases', fn () => ShopPurchase::factory()->create()],
    'currency payments' => [WebManagePermission::SHOP_VIEW, RoutesWebAdmin::MANAGE_CURRENCY_PAYMENTS_INDEX, 'CurrencyPayments/CurrencyPaymentList', 'payments', fn () => Payment::factory()->product(StripeProduct::factory()->currencyPack()->create())->create()],
    'ban appeals' => [WebReviewPermission::BAN_APPEALS_VIEW, RoutesWebAdmin::REVIEW_BAN_APPEALS_INDEX, 'BanAppeals/BanAppealList', 'banAppeals', fn () => BanAppeal::factory()->create()],
    'builder rank applications' => [WebReviewPermission::BUILD_RANK_APPS_VIEW, RoutesWebAdmin::REVIEW_BUILDER_RANKS_INDEX, 'BuilderRankApplications/BuilderRankApplicationList', 'applications', fn () => BuilderRankApplication::factory()->create()],
    'staff applications' => [WebReviewPermission::STAFF_APPS_VIEW, RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_INDEX, 'StaffApplications/StaffApplicationList', 'applications', fn () => StaffApplication::factory()->create()],
]);

it('keeps the sort order in the link to more rows', function () {
    $this->actingAs($this->createStaffAccountWithPermissions([WebManagePermission::DONATIONS_VIEW->value]));
    Donation::factory()->count(51)->create();

    $nextPageUrl = $this->getJson(route(RoutesWebAdmin::MANAGE_DONATIONS_INDEX, ['sort' => 'id', 'direction' => 'asc']))
        ->assertOk()
        ->json('next_page_url');

    expect($nextPageUrl)->toContain('sort=id')->toContain('direction=asc')->toContain('page=2');
});
