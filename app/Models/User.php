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
