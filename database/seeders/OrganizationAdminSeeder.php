<?php

namespace Database\Seeders;

use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class OrganizationAdminSeeder extends Seeder
{
    public function run(): void
    {
        $organizationCode = config('organization_admin.organization_code');
        $email = config('organization_admin.email');
        $password = config('organization_admin.password');

        foreach ([
            'ORGANIZATION_ADMIN_ORGANIZATION_CODE' => $organizationCode,
            'ORGANIZATION_ADMIN_EMAIL' => $email,
            'ORGANIZATION_ADMIN_PASSWORD' => $password,
        ] as $environmentName => $value) {
            if (! is_string($value) || $value === '') {
                throw new \RuntimeException("Set {$environmentName} before running the database seeder.");
            }
        }

        DB::transaction(function () use ($organizationCode, $email, $password): void {
            $organization = $this->organizationForSeeding($organizationCode);
            $admin = User::withTrashed()->firstWhere('email', $email);

            if ($admin === null) {
                $admin = User::query()->create([
                    'pseudo' => config('organization_admin.pseudo', 'admin'),
                    'email' => $email,
                    'password' => $password,
                ]);
            }

            $admin->forceFill([
                'status' => UserStatus::ACTIVE,
                'email_verified_at' => $admin->email_verified_at ?? now(),
                'deleted_at' => null,
            ])->save();

            $membership = DB::table('organization_users')
                ->where('organization_id', $organization->id)
                ->where('user_id', $admin->getKey())
                ->exists();
            $membershipAttributes = [
                'is_default' => true,
                'status' => 'ACTIVE',
                'joined_at' => now(),
                'updated_at' => now(),
            ];

            if ($membership) {
                DB::table('organization_users')
                    ->where('organization_id', $organization->id)
                    ->where('user_id', $admin->getKey())
                    ->update($membershipAttributes);
            } else {
                DB::table('organization_users')->insert([
                    ...$membershipAttributes,
                    'organization_id' => $organization->id,
                    'user_id' => $admin->getKey(),
                    'created_at' => now(),
                ]);
            }

            $registrar = app(PermissionRegistrar::class);
            $previousTeamId = $registrar->getPermissionsTeamId();

            try {
                $registrar->setPermissionsTeamId($organization->id);
                Role::findOrCreate(RoleCode::ADMIN->value, 'web');
                $admin->unsetRelation('roles')->unsetRelation('permissions');
                $admin->assignRole(RoleCode::ADMIN->value);
            } finally {
                $registrar->setPermissionsTeamId($previousTeamId);
            }
        });
    }

    private function organizationForSeeding(string $organizationCode): Organization
    {
        $existingOrganization = Organization::withTrashed()
            ->where('code', $organizationCode)
            ->first();

        if ($existingOrganization !== null) {
            if ($existingOrganization->trashed()) {
                throw new \RuntimeException('The configured organization code belongs to an archived organization. Restore it before seeding the administrator.');
            }

            if ($existingOrganization->type !== OrganizationType::CUSTOMER->value) {
                throw new \RuntimeException('The configured organization code is already used by a non-customer organization.');
            }

            return $existingOrganization;
        }

        $organizationName = config('organization_admin.organization_name');
        $organizationName = is_string($organizationName) && trim($organizationName) !== ''
            ? trim($organizationName)
            : Str::headline($organizationCode);
        $organizationName = mb_substr($organizationName, 0, 150);
        $slugBase = Str::slug($organizationName) ?: (Str::slug($organizationCode) ?: 'organization');
        $slug = $slugBase;
        $suffix = 1;

        while (Organization::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $slugBase.'-'.$suffix++;
        }

        return Organization::query()->create([
            'code' => $organizationCode,
            'name' => $organizationName,
            'slug' => $slug,
            'type' => OrganizationType::CUSTOMER->value,
            'status' => OrganizationStatus::ACTIVE->value,
        ]);
    }
}
