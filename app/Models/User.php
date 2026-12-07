<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Permission\PermissionRegistrar;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use HasRoles;
    use SoftDeletes;

    protected string $guard_name = 'web';

    protected $fillable = [
        'pseudo',
        'email',
        'phone',
        'password',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function canAccessSuperAdmin(): bool
    {
        if ($this->status !== UserStatus::ACTIVE) {
            return false;
        }

        $organizationId = Organization::query()->where('code', 'ANTACHECK-INTERNAL')->value('id');

        if ($organizationId === null) {
            return false;
        }

        $permissions = app(PermissionRegistrar::class);
        $previousTeamId = $permissions->getPermissionsTeamId();
        $permissions->setPermissionsTeamId($organizationId);

        try {
            return $this->roles()
                ->where('name', RoleCode::SUPER_ADMIN->value)
                ->where('guard_name', $this->guard_name)
                ->exists();
        } finally {
            $permissions->setPermissionsTeamId($previousTeamId);
        }
    }

    public function canAccessOrganizationAdmin(): bool
    {
        return $this->organizationAdminOrganization() !== null;
    }

    public function organizationAdminOrganization(): ?Organization
    {
        if ($this->status !== UserStatus::ACTIVE) {
            return null;
        }

        $organizationIds = DB::table('organization_users')
            ->join('organizations', 'organizations.id', '=', 'organization_users.organization_id')
            ->where('organization_users.user_id', $this->getKey())
            ->where('organization_users.status', 'ACTIVE')
            ->where('organizations.type', 'CUSTOMER')
            ->where('organizations.status', 'ACTIVE')
            ->whereNull('organizations.deleted_at')
            ->orderByDesc('organization_users.is_default')
            ->orderBy('organization_users.organization_id')
            ->pluck('organization_users.organization_id');

        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            foreach ($organizationIds as $organizationId) {
                $registrar->setPermissionsTeamId($organizationId);
                $this->unsetRelation('roles')->unsetRelation('permissions');

                if ($this->hasRole(RoleCode::ADMIN->value)) {
                    return Organization::query()->find($organizationId);
                }
            }

            return null;
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
            $this->unsetRelation('roles')->unsetRelation('permissions');
        }
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => UserStatus::class,
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
        ];
    }
}
