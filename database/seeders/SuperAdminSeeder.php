<?php

namespace Database\Seeders;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('super_admin.email');

        if (! is_string($email) || $email === '') {
            throw new \RuntimeException('Set SUPER_ADMIN_EMAIL before running the database seeder.');
        }

        $organizationId = DB::table('organizations')
            ->where('code', 'ANTACHECK-INTERNAL')
            ->value('id');

        if ($organizationId === null) {
            throw new \RuntimeException('Seed the internal organization before the super admin.');
        }

        $admin = User::withTrashed()->firstWhere('email', $email);

        if ($admin === null) {
            $password = config('super_admin.password');

            if (! is_string($password) || $password === '') {
                throw new \RuntimeException('Set SUPER_ADMIN_PASSWORD to create the initial administrator.');
            }

            $admin = User::query()->create([
                'pseudo' => config('super_admin.pseudo', 'superadmin'),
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
            ->where('organization_id', $organizationId)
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
                ->where('organization_id', $organizationId)
                ->where('user_id', $admin->getKey())
                ->update($membershipAttributes);
        } else {
            DB::table('organization_users')->insert([
                ...$membershipAttributes,
                'organization_id' => $organizationId,
                'user_id' => $admin->getKey(),
                'created_at' => now(),
            ]);
        }

        app(PermissionRegistrar::class)->setPermissionsTeamId($organizationId);
        $admin->unsetRelation('roles')->unsetRelation('permissions');
        $admin->assignRole(RoleCode::SUPER_ADMIN->value);
    }
}
