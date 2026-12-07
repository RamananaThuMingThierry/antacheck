<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OPTIONAL_MODULES = ['cooperatives', 'counter_attendance', 'manifolds'];

    public function up(): void
    {
        $moduleIds = DB::table('modules')->whereIn('code', self::OPTIONAL_MODULES)->pluck('id');
        $planIds = DB::table('plans')->whereIn('code', ['starter', 'business', 'enterprise'])->pluck('id');

        DB::table('plan_modules')->whereIn('plan_id', $planIds)->whereIn('module_id', $moduleIds)->delete();
    }

    public function down(): void
    {
        $moduleIds = DB::table('modules')->whereIn('code', self::OPTIONAL_MODULES)->pluck('id', 'code');
        $planIds = DB::table('plans')->whereIn('code', ['business', 'enterprise'])->pluck('id', 'code');
        $rows = [];

        foreach (['business', 'enterprise'] as $planCode) {
            foreach (self::OPTIONAL_MODULES as $moduleCode) {
                if (isset($planIds[$planCode], $moduleIds[$moduleCode])) {
                    $rows[] = ['plan_id' => $planIds[$planCode], 'module_id' => $moduleIds[$moduleCode], 'created_at' => now(), 'updated_at' => now()];
                }
            }
        }

        if ($rows !== []) {
            DB::table('plan_modules')->insertOrIgnore($rows);
        }
    }
};
