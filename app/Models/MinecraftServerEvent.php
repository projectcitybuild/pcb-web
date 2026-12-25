<?php

namespace App\Models;

use App\Core\Utilities\Traits\HasStaticTable;
use App\Domains\MinecraftEventBus\Data\ServerEventType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * An event that waits until the Minecraft server fetches and acknowledges it.
 */
final class MinecraftServerEvent extends Model
{
    use HasFactory;
    use HasStaticTable;

    public const UPDATED_AT = null;

    protected $table = 'minecraft_server_events';
    protected $fillable = [
        'server_id',
        'type',
        'key',
        'payload',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => ServerEventType::class,
            'payload' => 'array',
            'expires_at' => 'datetime',
        ];
    }
}
