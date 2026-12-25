<?php

namespace App\Models;

use App\Core\Domains\Auditing\AuditAttributes;
use App\Core\Domains\Auditing\Contracts\LinkableAuditModel;
use App\Core\Utilities\Traits\HasStaticTable;
use App\Http\Routes\RoutesWebAdmin;
use Database\Factories\ShopItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * Something that players buy with in-game currency.
 */
final class ShopItem extends Model implements AuditableContract, LinkableAuditModel
{
    use Auditable;

    /** @use HasFactory<ShopItemFactory> */
    use HasFactory;
    use HasStaticTable;

    protected $table = 'shop_items';
    protected $auditInclude = [
        'name',
        'description',
        'price',
        'is_listed',
    ];
    protected $fillable = [
        'name',
        'description',
        'price',
        'is_listed',
    ];
    protected $casts = [
        'price' => 'integer',
        'is_listed' => 'boolean',
    ];

    /** @return HasMany<ShopItemPerk, $this> */
    public function perks(): HasMany
    {
        return $this->hasMany(ShopItemPerk::class);
    }

    /**
     * What a buyer can wear in-game. Drafts aren't for sale yet.
     *
     * @return Collection<int, Cosmetic>
     */
    public function publishedCosmetics(): Collection
    {
        return $this->perks
            ->flatMap(fn (ShopItemPerk $itemPerk): Collection => $itemPerk->perk->cosmetics)
            ->whereNotNull('publishedRevision')
            ->unique('id')
            ->values();
    }

    public function getActivitySubjectLink(): string
    {
        return route(RoutesWebAdmin::MANAGE_SHOP_ITEMS_EDIT, $this);
    }

    public function getActivitySubjectName(): string
    {
        return "Shop Item {$this->name}";
    }

    public function auditAttributeConfig(): AuditAttributes
    {
        return AuditAttributes::build()
            ->add('name', 'description', 'price')
            ->addBoolean('is_listed')
            ->addArray('perks');
    }
}
