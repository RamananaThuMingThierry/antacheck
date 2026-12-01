<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlanPriceSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PlanSeeder::class);

        $planIds = DB::table('plans')->pluck('id', 'code');
        $effectiveFrom = '2026-01-01 00:00:00';
        $now = now();
        $definitions = [
            ['starter', 'monthly', '25000.00'],
            ['starter', 'yearly', '250000.00'],
            ['business', 'monthly', '75000.00'],
            ['business', 'yearly', '750000.00'],
        ];
        $prices = [];

        foreach ($definitions as [$planCode, $cycle, $amount]) {
            if (! isset($planIds[$planCode])) {
                continue;
            }

            $prices[] = [
                'plan_id' => $planIds[$planCode],
                'billing_cycle' => $cycle,
                'amount' => $amount,
                'currency' => 'MGA',
                'effective_from' => $effectiveFrom,
                'effective_until' => null,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('plan_prices')->upsert(
            $prices,
            ['plan_id', 'billing_cycle', 'currency', 'effective_from'],
            ['amount', 'effective_until', 'is_active', 'updated_at'],
        );
    }
}
