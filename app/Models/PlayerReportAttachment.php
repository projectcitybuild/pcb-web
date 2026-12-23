<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PlayerReportAttachment extends Model
{
    protected $table = 'minecraft_player_report_attachments';
    protected $fillable = [
        'path',
        'original_name',
        'mime_type',
        'file_size',
    ];

    /** @return BelongsTo<PlayerReport, $this> */
    public function playerReport(): BelongsTo
    {
        return $this->belongsTo(PlayerReport::class);
    }
}
