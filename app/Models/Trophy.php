<?php

namespace App\Models;

use App\Core\Domains\Auditing\AuditAttributes;
use App\Core\Domains\Auditing\Contracts\LinkableAuditModel;
use App\Core\Utilities\Traits\HasStaticTable;
use App\Http\Routes\RoutesWebAdmin;
use Database\Factories\TrophyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * An account's result in an event. Each account in a winning team has its own trophy.
 */
final class Trophy extends Model implements AuditableContract, LinkableAuditModel
{
    use Auditable;

    /** @use HasFactory<TrophyFactory> */
    use HasFactory;
    use HasStaticTable;

    protected $table = 'trophies';
    protected $auditInclude = [
        'account_id',
        'event_id',
        'event_name',
        'placement',
        'awarded_on',
    ];
    protected $fillable = [
        'account_id',
        'event_id',
        'event_name',
        'placement',
        'awarded_on',
    ];
    protected $casts = [
        'placement' => 'integer',
        'awarded_on' => 'date',
    ];

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function eventTitle(): string
    {
        return $this->event->title ?? $this->event_name ?? 'Event';
    }

    public function getActivitySubjectLink(): string
    {
        return route(RoutesWebAdmin::MANAGE_TROPHIES_EDIT, $this);
    }

    public function getActivitySubjectName(): string
    {
        return "Trophy {$this->id}";
    }

    public function auditAttributeConfig(): AuditAttributes
    {
        return AuditAttributes::build()
            ->addRelationship('account_id', Account::class)
            ->addRelationship('event_id', Event::class)
            ->add('event_name', 'placement', 'awarded_on');
    }
}
