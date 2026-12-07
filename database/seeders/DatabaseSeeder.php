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
            OrganizationAdminSeeder::class,
        ]);
    }
}
