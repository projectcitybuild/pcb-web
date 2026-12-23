<?php

namespace App\Models;

use App\Domains\MinecraftPlayerReports\Data\PlayerReportStatus;
use App\Domains\MinecraftPlayerReports\Data\PlayerReportVisibility;
use App\Domains\ReviewQueue\PendingReviewCountsObserver;
use Database\Factories\PlayerReportFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

#[ObservedBy(PendingReviewCountsObserver::class)]
final class PlayerReport extends Model
{
    /** @use HasFactory<PlayerReportFactory> */
    use HasFactory;
    use Notifiable;

    protected $table = 'minecraft_player_reports';
    protected $fillable = [
        'reporter_account_id',
        'reporter_name',
        'reporter_contact',
        'reporter_email',
        'reported_player_name',
        'subject',
        'details',
        'visibility',
        'status',
        'completion_message',
        'resolved_by_account_id',
        'resolved_at',
    ];
    protected $casts = [
        'status' => PlayerReportStatus::class,
        'visibility' => PlayerReportVisibility::class,
        'resolved_at' => 'datetime',
    ];

    /** @return BelongsTo<Account, $this> */
    public function reporterAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'reporter_account_id');
    }

    /** @return BelongsTo<Account, $this> */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'resolved_by_account_id');
    }

    /** @return BelongsToMany<Account, $this> */
    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(Account::class, 'minecraft_player_report_assignments')
            ->withPivot('assigned_by_account_id')
            ->withTimestamps();
    }

    /** @return HasMany<PlayerReportAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(PlayerReportAttachment::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', PlayerReportStatus::OPEN->value);
    }

    public function routeNotificationForDiscord(): ?string
    {
        return match ($this->visibility) {
            PlayerReportVisibility::STANDARD => config('discord.webhook_player_report_staff_channel'),
            PlayerReportVisibility::ADMINISTRATORS => config('discord.webhook_player_report_admin_channel'),
        };
    }
}
