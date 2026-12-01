<?php

namespace Database\Seeders;

use App\Enums\SubscriptionItemType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SubscriptionItemSeeder extends Seeder
{
    public function run(): void
    {
        $subscription = DB::table('subscriptions')->where('reference', SubscriptionSeeder::DEMO_REFERENCE)->first();

        if ($subscription === null) {
            $this->call(SubscriptionSeeder::class);
            $subscription = DB::table('subscriptions')->where('reference', SubscriptionSeeder::DEMO_REFERENCE)->first();
        }

        if ($subscription === null) {
            return;
        }

        $plan = DB::table('plans')->where('id', $subscription->plan_id)->first();
        $now = now();
        $items = [[
            'subscription_id' => $subscription->id,
            'module_id' => null,
            'item_type' => SubscriptionItemType::PLAN->value,
            'code' => $plan->code,
            'name' => $plan->name,
            'description' => $plan->description,
            'quantity' => 1,
            'unit_price' => $subscription->subtotal,
            'total_amount' => $subscription->subtotal,
            'is_included' => false,
            'is_active' => true,
            'configuration' => null,
            'started_at' => $subscription->started_at,
            'ended_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]];

        $modules = DB::table('plan_modules')
            ->join('modules', 'modules.id', '=', 'plan_modules.module_id')
            ->where('plan_modules.plan_id', $plan->id)
            ->whereNull('modules.deleted_at')
            ->select('modules.id', 'modules.code', 'modules.name', 'modules.description')
            ->get();

        foreach ($modules as $module) {
            $items[] = [
                'subscription_id' => $subscription->id,
                'module_id' => $module->id,
                'item_type' => SubscriptionItemType::MODULE->value,
                'code' => $module->code,
                'name' => $module->name,
                'description' => $module->description,
                'quantity' => 1,
                'unit_price' => 0,
                'total_amount' => 0,
                'is_included' => true,
                'is_active' => true,
                'configuration' => json_encode(['plan_code' => $plan->code], JSON_THROW_ON_ERROR),
                'started_at' => $subscription->started_at,
                'ended_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('subscription_items')->where('subscription_id', $subscription->id)->delete();
        DB::table('subscription_items')->insert($items);

        foreach ($modules as $module) {
            DB::table('organization_modules')->upsert([[
                'organization_id' => $subscription->organization_id,
                'module_id' => $module->id,
                'is_enabled' => true,
                'activated_at' => $subscription->started_at,
                'expires_at' => $subscription->current_period_end,
                'disabled_at' => null,
                'updated_at' => $now,
                'created_at' => $now,
            ]], ['organization_id', 'module_id'], ['is_enabled', 'activated_at', 'expires_at', 'disabled_at', 'updated_at']);
        }
    }
}
