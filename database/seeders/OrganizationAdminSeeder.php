<?php

namespace Database\Seeders;

use App\Enums\OrganizationType;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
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

        $organization = Organization::query()
            ->where('code', $organizationCode)
            ->where('type', OrganizationType::CUSTOMER->value)
            ->first();

        if ($organization === null) {
            throw new \RuntimeException('The organization admin seeder requires an existing customer organization matching ORGANIZATION_ADMIN_ORGANIZATION_CODE.');
        }

        DB::transaction(function () use ($organization, $email, $password): void {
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

}
