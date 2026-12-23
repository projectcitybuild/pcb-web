<?php

namespace App\Models;

use App\Core\Utilities\Traits\HasStaticTable;
use App\Domains\Milestones\UseCases\RecordReachedMilestones;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A record that an account reached a milestone.
 *
 * @see RecordReachedMilestones
 */
final class AccountMilestone extends Model
{
    use HasStaticTable;

    public $timestamps = false;
    protected $table = 'account_milestones';
    protected $fillable = [
        'account_id',
        'milestone_id',
        'reached_at',
    ];
    protected $casts = [
        'reached_at' => 'datetime',
    ];

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** @return BelongsTo<Milestone, $this> */
    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }
}
