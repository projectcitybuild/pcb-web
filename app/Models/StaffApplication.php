<?php

namespace App\Models;

use App\Core\Domains\Auditing\Contracts\LinkableAuditModel;
use App\Domains\ReviewDiscussions\Concerns\HasReviewDiscussions;
use App\Domains\ReviewQueue\PendingReviewCountsObserver;
use App\Domains\StaffApplications\Data\StaffApplicationStatus;
use App\Domains\StaffApplications\Data\StaffTeam;
use App\Http\Routes\RoutesWebAdmin;
use Database\Factories\StaffApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Notifications\Notifiable;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

#[ObservedBy(PendingReviewCountsObserver::class)]
final class StaffApplication extends Model implements AuditableContract, LinkableAuditModel
{
    use Auditable;

    /** @use HasFactory<StaffApplicationFactory> */
    use HasFactory;
    use HasReviewDiscussions;
    use Notifiable;

    protected $table = 'staff_applications';
    protected $auditEvents = ['created'];
    protected $auditInclude = [
        'account_id',
        'minecraft_alias',
        'discord_username',
        'team',
        'status',
    ];
    protected $fillable = [
        'account_id',
        'minecraft_alias',
        'discord_username',
        'real_name',
        'age',
        'pronouns',
        'services_used',
        'country',
        'timezone',
        'has_been_banned',
        'ban_explanation',
        'recommended_by',
        'team',
        'motivation',
        'additional_information',
        'other_server_positions',
        'status',
        'denied_reason',
        'closed_at',
    ];
    protected $casts = [
        'age' => 'integer',
        'services_used' => 'array',
        'has_been_banned' => 'boolean',
        'team' => StaffTeam::class,
        'status' => StaffApplicationStatus::class,
        'closed_at' => 'datetime',
    ];

    public function routeNotificationForMail(): string
    {
        return $this->account->email;
    }

    public function routeNotificationForDiscord(): ?string
    {
        return config('discord.webhook_staff_application_forum_channel');
    }

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function isReviewed(): bool
    {
        return $this->status !== StaffApplicationStatus::PENDING;
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', StaffApplicationStatus::PENDING);
    }

    public function getActivitySubjectLink(): ?string
    {
        return route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_SHOW, $this);
    }

    public function getActivitySubjectName(): ?string
    {
        return "Staff Application {$this->id}";
    }
}
