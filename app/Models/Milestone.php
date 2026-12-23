<?php

namespace App\Models;

use App\Core\Domains\Auditing\AuditAttributes;
use App\Core\Domains\Auditing\Contracts\LinkableAuditModel;
use App\Core\Utilities\Traits\HasStaticTable;
use App\Domains\Milestones\Data\MilestoneType;
use App\Http\Routes\RoutesWebAdmin;
use Database\Factories\MilestoneFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * An achievement that accounts reach automatically, once what its type measures is at the threshold.
 */
final class Milestone extends Model implements AuditableContract, LinkableAuditModel
{
    use Auditable;

    /** @use HasFactory<MilestoneFactory> */
    use HasFactory;
    use HasStaticTable;

    protected $table = 'milestones';
    protected $auditInclude = [
        'type',
        'threshold',
        'display_name',
        'unicode_icon',
    ];
    protected $fillable = [
        'type',
        'threshold',
        'display_name',
        'unicode_icon',
    ];
    protected $casts = [
        'type' => MilestoneType::class,
        'threshold' => 'integer',
    ];

    /** @return HasMany<AccountMilestone, $this> */
    public function accountMilestones(): HasMany
    {
        return $this->hasMany(AccountMilestone::class);
    }

    public function getActivitySubjectLink(): string
    {
        return route(RoutesWebAdmin::MANAGE_MILESTONES_EDIT, $this);
    }

    public function getActivitySubjectName(): string
    {
        return "Milestone {$this->display_name}";
    }

    public function auditAttributeConfig(): AuditAttributes
    {
        return AuditAttributes::build()
            ->add('type', 'threshold', 'display_name', 'unicode_icon');
    }
}
