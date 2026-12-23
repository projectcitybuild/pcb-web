<?php

namespace App\Models;

use Altek\Eventually\Eventually;
use App\Core\Domains\Auditing\AuditAttributes;
use App\Core\Domains\Auditing\Contracts\LinkableAuditModel;
use App\Core\Domains\Auditing\Redactors\MaskedValueRedactor;
use App\Core\Utilities\Traits\HasStaticTable;
use App\Http\Routes\RoutesWebAdmin;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

final class ServerToken extends Model implements AuditableContract, LinkableAuditModel
{
    use Auditable;
    use Eventually;
    use HasFactory;
    use HasStaticTable;

    protected $table = 'minecraft_server_tokens';
    protected $auditInclude = [
        'description',
        'token',
        'server_id',
    ];
    protected $attributeModifiers = [
        'token' => MaskedValueRedactor::class,
    ];
    protected $casts = [
        'token' => 'encrypted',
    ];
    protected $hidden = [
        'token',
        'token_hash',
    ];
    protected $fillable = [
        'token',
        'server_id',
        'description',
        'allowed_ips',
    ];

    public function setAttribute($key, $value)
    {
        parent::setAttribute($key, $value);

        if ($key === 'token' && is_string($value)) {
            $this->attributes['token_hash'] = self::hashToken($value);
        }

        return $this;
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function findByToken(string $token): ?self
    {
        return self::where('token_hash', self::hashToken($token))->first();
    }

    /**
     * @return BelongsTo<Server, $this>
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class, 'server_id');
    }

    public function getActivitySubjectLink(): string
    {
        return route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_EDIT, $this);
    }

    public function getActivitySubjectName(): ?string
    {
        return $this->description;
    }

    public function auditAttributeConfig(): AuditAttributes
    {
        return AuditAttributes::build()
            ->add('description', 'token')
            ->addRelationship('server_id', Server::class);
    }
}
