<?php

namespace App\Http\Data\Admin\Manage\Accounts;

use App\Core\Utilities\Redact;
use App\Http\Data\Admin\Manage\Donations\AdminDonationData;
use App\Http\Data\Admin\Manage\Trophies\AdminTrophyData;
use App\Http\Data\Api\v3\Players\MinecraftPlayerData;
use App\Models\Account;
use App\Models\Donation;
use App\Models\MinecraftPlayer;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

class AdminAccountData extends Data
{
    /**
     * @param  array<AdminAccountRoleData>|null  $roles
     * @param  array<AdminAccountBadgeData>|null  $badges
     * @param  array<AdminTrophyData>|null  $trophies
     * @param  array<AdminAccountMilestoneData>|null  $milestones
     * @param  array<MinecraftPlayerData>|null  $minecraft_account
     * @param  AdminDiscordAccountData|null  $discord_account
     * @param  array<AdminDonationData>|null  $donations
     * @param  array<AdminEmailChangeData>|null  $email_change_requests
     * @param  array<AdminAccountActivationData>|null  $activations
     */
    public function __construct(
        public int $id,
        public string $username,
        public string $email,
        public bool $activated,
        public bool $is_deleted,
        public bool|int|null $terms_accepted,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $last_login_at,
        public bool $is_totp_enabled,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $created_at,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $updated_at,
        public Optional|array|null $roles,
        public Optional|array|null $badges,
        public Optional|array|null $trophies,
        public Optional|array|null $milestones,
        public Optional|array|null $minecraft_account,
        public Optional|AdminDiscordAccountData|null $discord_account,
        public Optional|array|null $donations,
        public Optional|array|null $email_change_requests,
        public Optional|array|null $activations,
    ) {}

    public static function fromModel(Account $account, bool $canViewEmail): self
    {
        return new self(
            id: $account->id,
            username: $account->username,
            email: $canViewEmail ? $account->email : Redact::email($account->email),
            activated: $account->activated,
            is_deleted: $account->isDeleted(),
            terms_accepted: $account->terms_accepted,
            last_login_at: $account->last_login_at,
            is_totp_enabled: $account->is_totp_enabled,
            created_at: $account->created_at,
            updated_at: $account->updated_at,
            roles: self::loadedRelation($account, 'roles', AdminAccountRoleData::fromModel(...)),
            badges: self::loadedRelation($account, 'badges', AdminAccountBadgeData::fromModel(...)),
            trophies: self::loadedRelation($account, 'trophies', AdminTrophyData::fromModel(...)),
            milestones: self::loadedRelation($account, 'milestones', AdminAccountMilestoneData::fromModel(...)),
            minecraft_account: self::loadedRelation($account, 'minecraftAccount', fn (MinecraftPlayer $player) => MinecraftPlayerData::fromModel($player, $canViewEmail)),
            discord_account: match (true) {
                ! $account->relationLoaded('discordAccount') => Optional::create(),
                $account->discordAccount === null => null,
                default => AdminDiscordAccountData::fromModel($account->discordAccount),
            },
            donations: self::loadedRelation($account, 'donations', fn (Donation $donation) => AdminDonationData::fromModel($donation, $canViewEmail)),
            email_change_requests: self::loadedRelation($account, 'emailChangeRequests', AdminEmailChangeData::fromModel(...)),
            activations: self::loadedRelation($account, 'activations', AdminAccountActivationData::fromModel(...)),
        );
    }

    private static function loadedRelation(Account $account, string $relation, callable $map): Optional|array|null
    {
        if (! $account->relationLoaded($relation)) {
            return Optional::create();
        }

        return $account->getRelation($relation)?->map(fn (Model $related): mixed => $map($related))->all();
    }
}
