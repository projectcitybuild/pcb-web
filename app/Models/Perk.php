<?php

namespace App\Models;

use App\Core\Domains\Auditing\AuditAttributes;
use App\Core\Domains\Auditing\Contracts\LinkableAuditModel;
use App\Core\Utilities\Traits\HasStaticTable;
use App\Domains\Perks\Data\PerkStacking;
use App\Http\Routes\RoutesWebAdmin;
use Database\Factories\PerkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * Something extra that an account can be granted in-game, such as a permission or more homes.
 */
/**
 * @property-read bool $grants_exists Only when loaded with `withExists`
 * @property-read bool $shop_items_exists Only when loaded with `withExists`
 */
final class Perk extends Model implements AuditableContract, LinkableAuditModel
{
    use Auditable;

    /** @use HasFactory<PerkFactory> */
    use HasFactory;
    use HasStaticTable;

    protected $table = 'perks';
    protected $auditInclude = [
        'name',
        'description',
        'additional_homes',
        'stacking',
        'max_quantity',
    ];
    protected $fillable = [
        'name',
        'description',
        'additional_homes',
        'stacking',
        'max_quantity',
    ];
    protected $casts = [
        'additional_homes' => 'integer',
        'stacking' => PerkStacking::class,
        'max_quantity' => 'integer',
    ];

    /** @return HasMany<PerkPermission, $this> */
    public function permissions(): HasMany
    {
        return $this->hasMany(PerkPermission::class);
    }

    /** @return BelongsToMany<Cosmetic, $this> */
    public function cosmetics(): BelongsToMany
    {
        return $this->belongsToMany(Cosmetic::class, 'perk_cosmetics');
    }

    /** @return HasMany<PerkGrant, $this> */
    public function grants(): HasMany
    {
        return $this->hasMany(PerkGrant::class);
    }

    /** @return HasMany<ShopItemPerk, $this> */
    public function shopItems(): HasMany
    {
        return $this->hasMany(ShopItemPerk::class);
    }

    public function getActivitySubjectLink(): string
    {
        return route(RoutesWebAdmin::MANAGE_PERKS_EDIT, $this);
    }

    public function getActivitySubjectName(): string
    {
        return "Perk {$this->name}";
    }

    public function auditAttributeConfig(): AuditAttributes
    {
        return AuditAttributes::build()
            ->add('name', 'description', 'additional_homes', 'stacking', 'max_quantity')
            ->addArray('permission_nodes', 'cosmetics');
    }
}
