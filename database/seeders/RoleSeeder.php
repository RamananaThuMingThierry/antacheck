<?php

namespace Database\Seeders;

use App\Enums\RoleCode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $organizationId = DB::table('organizations')
            ->where('code', 'ANTACHECK-INTERNAL')
            ->value('id');

        if ($organizationId === null) {
            throw new \RuntimeException('Seed the internal organization before seeding roles.');
        }

        app(PermissionRegistrar::class)->setPermissionsTeamId($organizationId);

        $role = Role::findOrCreate(RoleCode::SUPER_ADMIN->value, 'web');
        $role->syncPermissions(Permission::query()->where('guard_name', 'web')->get());
    }
}
