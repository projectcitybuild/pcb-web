<?php

namespace App\Models;

use App\Core\Domains\Auditing\AuditAttributes;
use App\Core\Domains\Auditing\Contracts\LinkableAuditModel;
use App\Core\Domains\Payment\Data\ProductKind;
use App\Core\Utilities\MoneyFormatter;
use App\Core\Utilities\Traits\HasStaticTable;
use App\Http\Routes\RoutesWebAdmin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

final class StripeProduct extends Model implements AuditableContract, LinkableAuditModel
{
    use Auditable;
    use HasFactory;
    use HasStaticTable;

    protected $table = 'stripe_products';
    protected $auditInclude = [
        'name',
        'description',
        'price_id',
        'is_listed',
    ];
    protected $fillable = [
        'kind',
        'name',
        'description',
        'price_id',
        'product_id',
        'donation_tier_id',
        'unit_amount',
        'currency',
        'is_listed',
        'created_at',
        'updated_at',
    ];
    protected $attributes = [
        'kind' => ProductKind::DONATION->value,
    ];
    protected $casts = [
        'kind' => ProductKind::class,
        'unit_amount' => 'integer',
        'is_listed' => 'boolean',
    ];

    /** @return BelongsTo<DonationTier, $this> */
    public function donationTier(): BelongsTo
    {
        return $this->belongsTo(
            related: DonationTier::class,
            foreignKey: 'donation_tier_id',
        );
    }

    /**
     * Only for shop products. A donation grants its tier instead.
     *
     * @return HasMany<ProductPerk, $this>
     */
    public function perks(): HasMany
    {
        return $this->hasMany(ProductPerk::class);
    }

    public function scopeWhereForShop(Builder $query): void
    {
        $query->where('kind', ProductKind::SHOP);
    }

    public function formattedPrice(): ?string
    {
        if ($this->unit_amount === null || $this->currency === null) {
            return null;
        }

        return MoneyFormatter::format($this->unit_amount, $this->currency);
    }

    public function getActivitySubjectLink(): ?string
    {
        return $this->kind === ProductKind::SHOP
            ? route(RoutesWebAdmin::MANAGE_PRODUCTS_EDIT, $this)
            : null;
    }

    public function getActivitySubjectName(): ?string
    {
        return 'Product '.($this->name ?? $this->price_id);
    }

    public function auditAttributeConfig(): AuditAttributes
    {
        return AuditAttributes::build()
            ->add('name', 'description', 'price_id')
            ->addBoolean('is_listed')
            ->addArray('perks');
    }
}
