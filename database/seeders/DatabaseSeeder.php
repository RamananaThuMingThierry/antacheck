<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            InternalOrganizationSeeder::class,
            ServiceSeeder::class,
            PlanSeeder::class,
            PlanPriceSeeder::class,
            PlanModuleSeeder::class,
            SubscriptionSeeder::class,
            SubscriptionItemSeeder::class,
            PermissionSeeder::class,
            RoleSeeder::class,
            SuperAdminSeeder::class,
        ]);

        $organizationAdminConfig = [
            'ORGANIZATION_ADMIN_ORGANIZATION_CODE' => config('organization_admin.organization_code'),
            'ORGANIZATION_ADMIN_EMAIL' => config('organization_admin.email'),
            'ORGANIZATION_ADMIN_PASSWORD' => config('organization_admin.password'),
        ];
        $missingConfiguration = array_keys(array_filter(
            $organizationAdminConfig,
            static fn (mixed $value): bool => ! is_string($value) || $value === '',
        ));

        if ($missingConfiguration === []) {
            $this->call(OrganizationAdminSeeder::class);
        } else {
            $this->command?->warn(
                'Skipping OrganizationAdminSeeder; configure '.implode(', ', $missingConfiguration).' to seed an organization administrator.'
            );
        }

        $this->call([
            SiteSeeder::class,
            DepartmentSeeder::class,
            PositionSeeder::class,
            EmployeeSeeder::class,
        ]);

        $this->call(AttendancePolicySeeder::class);
        $this->call(WorkScheduleSeeder::class);
        $this->call(PlanningSeeder::class);
    }
}
