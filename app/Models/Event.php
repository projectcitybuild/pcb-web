<?php

namespace App\Models;

use App\Core\Domains\Auditing\AuditAttributes;
use App\Core\Domains\Auditing\Contracts\LinkableAuditModel;
use App\Core\Utilities\Traits\HasStaticTable;
use App\Http\Routes\RoutesWebAdmin;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * A community event, such as a build competition.
 */
final class Event extends Model implements AuditableContract, LinkableAuditModel
{
    use Auditable;

    /** @use HasFactory<EventFactory> */
    use HasFactory;
    use HasStaticTable;

    protected $table = 'events';
    protected $auditInclude = [
        'title',
        'description',
        'starts_on',
        'ends_on',
    ];
    protected $fillable = [
        'title',
        'description',
        'starts_on',
        'ends_on',
    ];
    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
    ];

    /** @return HasMany<Trophy, $this> */
    public function trophies(): HasMany
    {
        return $this->hasMany(Trophy::class);
    }

    public function getActivitySubjectLink(): string
    {
        return route(RoutesWebAdmin::MANAGE_EVENTS_EDIT, $this);
    }

    public function getActivitySubjectName(): string
    {
        return "Event {$this->title}";
    }

    public function auditAttributeConfig(): AuditAttributes
    {
        return AuditAttributes::build()
            ->add('title', 'starts_on', 'ends_on')
            ->addMultiline('description');
    }
}
