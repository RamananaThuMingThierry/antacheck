<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlanModuleSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ModuleSeeder::class,
            PlanSeeder::class,
        ]);

        $planIds = DB::table('plans')->pluck('id', 'code');
        $moduleIds = DB::table('modules')->pluck('id', 'code');
        $now = now();

        $modulesByPlan = [
            'starter' => ['attendance', 'employees', 'scheduling', 'leave_management', 'reports', 'organization_structure', 'badges'],
            'business' => ['attendance', 'employees', 'scheduling', 'leave_management', 'reports', 'organization_structure', 'cooperatives', 'counter_attendance', 'manifolds', 'equipment', 'badges', 'devices', 'missions', 'approvals', 'user_management'],
            'enterprise' => ['attendance', 'employees', 'scheduling', 'leave_management', 'reports', 'organization_structure', 'cooperatives', 'counter_attendance', 'manifolds', 'equipment', 'badges', 'devices', 'missions', 'approvals', 'user_management'],
        ];
        $assignments = [];

        foreach ($modulesByPlan as $planCode => $codes) {
            if (! isset($planIds[$planCode])) {
                continue;
            }

            foreach ($codes as $moduleCode) {
                if (! isset($moduleIds[$moduleCode])) {
                    continue;
                }

                $assignments[] = [
                    'plan_id' => $planIds[$planCode],
                    'module_id' => $moduleIds[$moduleCode],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('plan_modules')->upsert($assignments, ['plan_id', 'module_id'], ['updated_at']);
    }
}
