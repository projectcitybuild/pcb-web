<?php

namespace App\Http\Data\Admin\Auditing\Activity;

use App\Core\Domains\Auditing\Contracts\LinkableAuditModel;
use App\Core\Domains\Payment\Data\ProductKind;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\Badge;
use App\Models\BanAppeal;
use App\Models\BuilderRankApplication;
use App\Models\DiscordRoleMapping;
use App\Models\Donation;
use App\Models\DonationPerk;
use App\Models\DonationTier;
use App\Models\Event;
use App\Models\GameIPBan;
use App\Models\GamePlayerBan;
use App\Models\Milestone;
use App\Models\MinecraftBuild;
use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftWarp;
use App\Models\MinecraftWorld;
use App\Models\Perk;
use App\Models\PerkGrant;
use App\Models\PlayerOpElevation;
use App\Models\PlayerWarning;
use App\Models\Role;
use App\Models\Server;
use App\Models\ServerToken;
use App\Models\ShopItem;
use App\Models\StaffApplication;
use App\Models\StripeProduct;
use App\Models\Trophy;
use LogicException;

/**
 * Decides which admin page shows a model that is mentioned in an audit.
 */
final class AuditSubjectUrl
{
    /**
     * @return string|null Null if no admin page shows the model
     */
    public static function for(LinkableAuditModel $subject): ?string
    {
        return match (true) {
            $subject instanceof Account => route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $subject),
            $subject instanceof Badge => route(RoutesWebAdmin::MANAGE_BADGES_EDIT, $subject),
            $subject instanceof BanAppeal => route(RoutesWebAdmin::REVIEW_BAN_APPEALS_SHOW, $subject),
            $subject instanceof BuilderRankApplication => route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_SHOW, $subject),
            $subject instanceof DiscordRoleMapping => route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_INDEX),
            $subject instanceof Donation => route(RoutesWebAdmin::MANAGE_DONATIONS_SHOW, $subject),
            $subject instanceof DonationPerk => route(RoutesWebAdmin::MANAGE_DONATIONS_SHOW, $subject->donation_id).'#perk-'.$subject->id,
            $subject instanceof Event => route(RoutesWebAdmin::MANAGE_EVENTS_EDIT, $subject),
            $subject instanceof GameIPBan => route(RoutesWebAdmin::MANAGE_IP_BANS_EDIT, $subject),
            $subject instanceof GamePlayerBan => route(RoutesWebAdmin::MANAGE_PLAYER_BANS_EDIT, $subject),
            $subject instanceof Milestone => route(RoutesWebAdmin::MANAGE_MILESTONES_EDIT, $subject),
            $subject instanceof MinecraftHome => route(RoutesWebAdmin::MANAGE_HOMES_INDEX),
            $subject instanceof MinecraftPlayer => route(RoutesWebAdmin::MANAGE_PLAYERS_SHOW, $subject),
            $subject instanceof MinecraftWarp => route(RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_EDIT, $subject),
            $subject instanceof MinecraftWorld => route(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_EDIT, $subject),
            $subject instanceof Perk => route(RoutesWebAdmin::MANAGE_PERKS_EDIT, $subject),
            $subject instanceof PlayerOpElevation => $subject->player ? self::for($subject->player) : null,
            $subject instanceof PlayerWarning => route(RoutesWebAdmin::MANAGE_WARNINGS_EDIT, $subject),
            $subject instanceof Role => route(RoutesWebAdmin::MANAGE_ROLES_INDEX).'#role-'.$subject->id,
            $subject instanceof Server => route(RoutesWebAdmin::MANAGE_SERVERS_EDIT, $subject),
            $subject instanceof ServerToken => route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_EDIT, $subject),
            $subject instanceof ShopItem => route(RoutesWebAdmin::MANAGE_SHOP_ITEMS_EDIT, $subject),
            $subject instanceof StaffApplication => route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_SHOW, $subject),
            $subject instanceof StripeProduct => $subject->kind === ProductKind::CURRENCY
                ? route(RoutesWebAdmin::MANAGE_PRODUCTS_EDIT, $subject)
                : null,
            $subject instanceof Trophy => route(RoutesWebAdmin::MANAGE_TROPHIES_EDIT, $subject),
            $subject instanceof DonationTier,
            $subject instanceof MinecraftBuild,
            $subject instanceof PerkGrant => null,
            default => throw new LogicException('Decide which admin page shows '.$subject::class),
        };
    }
}
