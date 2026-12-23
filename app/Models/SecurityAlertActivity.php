<?php

namespace App\Models;

use Database\Factories\SecurityAlertActivityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class SecurityAlertActivity extends Model
{
    /** @use HasFactory<SecurityAlertActivityFactory> */
    use HasFactory;

    protected $fillable = [
        'security_alert_id',
        'account_id',
        'action',
        'note',
        'metadata',
    ];
    protected $casts = [
        'metadata' => 'array',
    ];

    /** @return BelongsTo<SecurityAlert, $this> */
    public function alert(): BelongsTo
    {
        return $this->belongsTo(SecurityAlert::class, 'security_alert_id');
    }

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
