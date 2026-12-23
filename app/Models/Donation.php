<?php

namespace App\Models;

use App\Core\Domains\Auditing\AuditAttributes;
use App\Core\Domains\Auditing\Contracts\LinkableAuditModel;
use App\Core\Utilities\Traits\HasStaticTable;
use App\Http\Routes\RoutesWebAdmin;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Money\Currencies\ISOCurrencies;
use Money\Currency;
use Money\Formatter\IntlMoneyFormatter;
use Money\Money;
use NumberFormatter;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

final class Donation extends Model implements AuditableContract, LinkableAuditModel
{
    use Auditable;
    use HasFactory;
    use HasStaticTable;

    protected $table = 'donations';
    protected $auditInclude = [
        'account_id',
        'amount',
        'is_public',
        'created_at',
    ];
    protected $auditTimestamps = true;
    protected $fillable = [
        'account_id',
        'amount',
        'payment_id',
        'is_public',
        'created_at',
        'updated_at',
    ];
    protected $casts = [
        'is_public' => 'boolean',
    ];

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(
            related: Account::class,
            foreignKey: 'account_id',
        );
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(
            related: Payment::class,
            foreignKey: 'payment_id',
        );
    }

    /** @return HasMany<DonationPerk, $this> */
    public function perks(): HasMany
    {
        return $this->hasMany(
            related: DonationPerk::class,
            foreignKey: 'donation_id',
        );
    }

    /**
     * Whether the donor can be shown alongside this donation, rather than as anonymous.
     */
    public function isDonorShownPublicly(): bool
    {
        return $this->is_public && $this->account !== null;
    }

    public function formattedPaidAmount(): string
    {
        $payment = $this->payment;
        if ($payment !== null) {
            $money = new Money($payment->paid_unit_amount, new Currency($payment->paid_currency));
        } else {
            // Legacy
            $money = Money::USD($this->amount);
        }
        return $this->formatMoney($money);
    }

    /**
     * The amount paid across every unit (e.g. every month bought in a one-time donation).
     */
    public function formattedTotalPaidAmount(): string
    {
        $payment = $this->payment;
        if ($payment === null) {
            return $this->formattedPaidAmount();
        }
        $money = new Money($payment->paid_unit_amount, new Currency($payment->paid_currency));
        return $this->formatMoney($money->multiply($payment->unit_quantity));
    }

    private function formatMoney(Money $money): string
    {
        $numberFormatter = new NumberFormatter('en_US', NumberFormatter::CURRENCY);
        $moneyFormatter = new IntlMoneyFormatter($numberFormatter, new ISOCurrencies);
        return $moneyFormatter->format($money);
    }

    public function getActivitySubjectLink(): ?string
    {
        return route(RoutesWebAdmin::MANAGE_DONATIONS_SHOW, $this);
    }

    public function getActivitySubjectName(): ?string
    {
        return "Donation {$this->id}";
    }

    public function auditAttributeConfig(): AuditAttributes
    {
        return AuditAttributes::build()
            ->addRelationship('account_id', Account::class)
            ->add('amount', 'is_public', 'created_at');
    }
}
