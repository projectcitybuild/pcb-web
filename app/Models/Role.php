<?php

namespace App\Models;

use App\Core\Domains\Auditing\AuditAttributes;
use App\Core\Domains\Auditing\Contracts\LinkableAuditModel;
use App\Core\Utilities\Traits\HasStaticTable;
use App\Http\Routes\RoutesWebAdmin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

final class Role extends Model implements AuditableContract, LinkableAuditModel
{
    use Auditable;
    use HasFactory;
    use HasStaticTable;

    protected $table = 'roles';
    protected $auditInclude = [
        'name',
        'alias',
        'is_default',
        'is_admin',
        'minecraft_name',
        'minecraft_display_name',
        'minecraft_hover_text',
        'display_priority',
        'role_type',
        'additional_homes',
    ];
    protected $fillable = [
        'name',
        'alias',
        'is_default',
        'is_admin',
        'minecraft_name',
        'minecraft_display_name',
        'minecraft_hover_text',
        'display_priority',
        'role_type',
        'additional_homes',
    ];
    protected $casts = [
        'is_default' => 'boolean',
        'is_admin' => 'boolean',
    ];
    public $timestamps = false;

    /**
     * Web permissions only. Minecraft permissions come from the LuckPerms group and from perks.
     *
     * @return HasMany<RoleWebPermission, $this>
     */
    public function permissions(): HasMany
    {
        return $this->hasMany(RoleWebPermission::class);
    }

    /** @return BelongsToMany<Account, $this> */
    public function accounts(): BelongsToMany
    {
        return $this->belongsToMany(
            related: Account::class,
            table: 'roles_accounts',
            foreignPivotKey: 'role_id',
            relatedPivotKey: 'account_id',
        );
    }

    /** @return HasMany<DiscordRoleMapping, $this> */
    public function discordRoleMappings(): HasMany
    {
        return $this->hasMany(DiscordRoleMapping::class);
    }

    public function scopeWhereDefault(Builder $query)
    {
        $query->where('is_default', true);
    }

    public function scopeWhereBuildType(Builder $query)
    {
        $query->where('role_type', 'build');
    }

    public function scopeWhereTrustType(Builder $query)
    {
        $query->where('role_type', 'trust');
    }

    public function scopeWhereNotDonorType(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereNull('role_type')
            ->orWhere('role_type', '!=', 'donor'));
    }

    public function isDonorType(): bool
    {
        return $this->role_type === 'donor';
    }

    public function getActivitySubjectLink(): string
    {
        return route(RoutesWebAdmin::MANAGE_ROLES_INDEX).'#role-'.$this->id;
    }

    public function getActivitySubjectName(): string
    {
        return "Role {$this->name}";
    }

    public function auditAttributeConfig(): AuditAttributes
    {
        return AuditAttributes::build()
            ->add(
                'name',
                'alias',
                'minecraft_name',
                'minecraft_display_name',
                'minecraft_hover_text',
                'display_priority',
                'role_type',
                'additional_homes',
            )
            ->addBoolean('is_default', 'is_admin')
            ->addArray('permission_names');
    }

    public static function getDonorOrThrow(): Role
    {
        $role = Role::where('name', 'donator')->first();
        throw_if($role === null, 'Could not find donor role');
        return $role;
    }
}
