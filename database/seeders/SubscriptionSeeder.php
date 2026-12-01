<?php

namespace Database\Seeders;

use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Enums\SubscriptionStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SubscriptionSeeder extends Seeder
{
    public const DEMO_REFERENCE = 'SUB-DEMO-001';

    public function run(): void
    {
        $this->call([PlanSeeder::class, PlanPriceSeeder::class, PlanModuleSeeder::class]);

        $now = now();
        DB::table('organizations')->updateOrInsert(
            ['code' => 'ANTACHECK-DEMO'],
            [
                'name' => 'Organisation Démo AntaCheck',
                'legal_name' => 'Organisation Démo AntaCheck',
                'slug' => 'antacheck-demo',
                'type' => OrganizationType::CUSTOMER->value,
                'status' => OrganizationStatus::ACTIVE->value,
                'country' => 'MG',
                'timezone' => 'Indian/Antananarivo',
                'currency' => 'MGA',
                'updated_at' => $now,
                'created_at' => $now,
                'deleted_at' => null,
            ],
        );

        $organizationId = DB::table('organizations')->where('code', 'ANTACHECK-DEMO')->value('id');
        $plan = DB::table('plans')->where('code', 'business')->whereNull('deleted_at')->first();

        if ($organizationId === null || $plan === null) {
            return;
        }

        $price = DB::table('plan_prices')
            ->where('plan_id', $plan->id)
            ->where('billing_cycle', 'monthly')
            ->where('currency', 'MGA')
            ->where('is_active', true)
            ->where('effective_from', '<=', $now)
            ->where(fn ($query) => $query->whereNull('effective_until')->orWhere('effective_until', '>=', $now))
            ->orderByDesc('effective_from')
            ->first();
        $periodStart = $now->copy()->startOfDay();
        $periodEnd = $periodStart->copy()->addMonth();

        $limits = [
            'max_employees' => $plan->max_employees,
            'max_users' => $plan->max_users,
            'max_sites' => $plan->max_sites,
            'max_devices' => $plan->max_devices,
            'max_cooperatives' => $plan->max_cooperatives,
            'max_counters' => $plan->max_counters,
        ];
        $amount = (float) ($price->amount ?? 0);

        DB::table('subscriptions')->upsert([[
            'organization_id' => $organizationId,
            'plan_id' => $plan->id,
            'plan_price_id' => $price->id ?? null,
            'reference' => self::DEMO_REFERENCE,
            'plan_name' => $plan->name,
            'billing_cycle' => $price->billing_cycle ?? 'monthly',
            'currency' => $price->currency ?? 'MGA',
            'subtotal' => $amount,
            'discount_amount' => 0,
            'total_amount' => $amount,
            'limits' => json_encode($limits, JSON_THROW_ON_ERROR),
            'status' => SubscriptionStatus::ACTIVE->value,
            'started_at' => $periodStart,
            'current_period_start' => $periodStart,
            'current_period_end' => $periodEnd,
            'next_billing_at' => $periodEnd,
            'auto_renew' => true,
            'cancel_at_period_end' => false,
            'notes' => 'Abonnement de démonstration créé par les seeders.',
            'deleted_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]], ['reference'], [
            'organization_id', 'plan_id', 'plan_price_id', 'plan_name', 'billing_cycle', 'currency',
            'subtotal', 'discount_amount', 'total_amount', 'limits', 'status', 'started_at',
            'current_period_start', 'current_period_end', 'next_billing_at', 'auto_renew',
            'cancel_at_period_end', 'notes', 'updated_at', 'deleted_at',
        ]);
    }
}
