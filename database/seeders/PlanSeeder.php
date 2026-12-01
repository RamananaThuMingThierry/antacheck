<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'code' => 'starter',
                'name' => 'Starter',
                'description' => 'Offre adaptée aux petites entreprises.',
                'max_employees' => 30,
                'max_users' => 5,
                'max_sites' => 1,
                'max_devices' => 2,
                'max_cooperatives' => 0,
                'max_counters' => 0,
                'trial_days' => 14,
                'is_custom' => false,
                'is_public' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'business',
                'name' => 'Business',
                'description' => 'Offre adaptée aux entreprises en croissance.',
                'max_employees' => 100,
                'max_users' => 20,
                'max_sites' => 3,
                'max_devices' => 5,
                'max_cooperatives' => 5,
                'max_counters' => 20,
                'trial_days' => 14,
                'is_custom' => false,
                'is_public' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'code' => 'enterprise',
                'name' => 'Enterprise',
                'description' => 'Offre complète pour les grandes entreprises.',
                'max_employees' => 300,
                'max_users' => 50,
                'max_sites' => 10,
                'max_devices' => 15,
                'max_cooperatives' => 20,
                'max_counters' => 100,
                'trial_days' => 14,
                'is_custom' => false,
                'is_public' => true,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'code' => 'custom',
                'name' => 'Sur mesure',
                'description' => 'Offre personnalisable selon les besoins de l’entreprise.',
                'max_employees' => null,
                'max_users' => null,
                'max_sites' => null,
                'max_devices' => null,
                'max_cooperatives' => null,
                'max_counters' => null,
                'trial_days' => 0,
                'is_custom' => true,
                'is_public' => false,
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        $now = now();
        DB::table('plans')->upsert(
            array_map(fn (array $plan): array => [...$plan, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null], $plans),
            ['code'],
            ['name', 'description', 'max_employees', 'max_users', 'max_sites', 'max_devices', 'max_cooperatives', 'max_counters', 'trial_days', 'is_custom', 'is_public', 'is_active', 'sort_order', 'updated_at', 'deleted_at'],
        );
    }
}
