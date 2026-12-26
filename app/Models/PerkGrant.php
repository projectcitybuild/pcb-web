<?php

namespace App\Models;

use App\Core\Domains\Auditing\AuditAttributes;
use App\Core\Domains\Auditing\Concerns\AppendsSystemAuditTag;
use App\Core\Domains\Auditing\Contracts\LinkableAuditModel;
use App\Core\Utilities\Traits\HasStaticTable;
use App\Domains\Perks\Data\PerkGrantSource;
use App\Domains\Perks\UseCases\GrantPerk;
use App\Domains\Perks\UseCases\RevokePerk;
use Database\Factories\PerkGrantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * A record that an account was given a perk.
 *
 * @see GrantPerk
 * @see RevokePerk
 */
final class PerkGrant extends Model implements AuditableContract, LinkableAuditModel
{
    use AppendsSystemAuditTag;
    use Auditable;

    /** @use HasFactory<PerkGrantFactory> */
    use HasFactory;
    use HasStaticTable;

    /**
     * A timed grant keeps applying for this long after it expires, in case a renewal payment is slightly delayed.
     */
    public const int GRACE_HOURS = 12;

    protected $table = 'perk_grants';
    protected $auditInclude = [
        'account_id',
        'perk_id',
        'source',
        'quantity',
        'starts_at',
        'expires_at',
        'revoked_at',
        'revoke_reason',
    ];
    protected $fillable = [
        'account_id',
        'perk_id',
        'source',
        'shop_purchase_id',
        'quantity',
        'starts_at',
        'expires_at',
        'revoked_at',
        'revoke_reason',
    ];
    protected $casts = [
        'source' => PerkGrantSource::class,
        'quantity' => 'integer',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** @return BelongsTo<Perk, $this> */
    public function perk(): BelongsTo
    {
        return $this->belongsTo(Perk::class);
    }

    /** @return BelongsTo<ShopPurchase, $this> */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(ShopPurchase::class, 'shop_purchase_id');
    }

    public function getActivitySubjectName(): string
    {
        return "Perk Grant {$this->id}";
    }

    public function auditAttributeConfig(): AuditAttributes
    {
        return AuditAttributes::build()
            ->addRelationship('account_id', Account::class)
            ->addRelationship('perk_id', Perk::class)
            ->add('source', 'quantity', 'starts_at', 'expires_at', 'revoked_at', 'revoke_reason');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function transformAudit(array $data): array
    {
        return $this->appendSystemAuditTag($data);
    }
}
