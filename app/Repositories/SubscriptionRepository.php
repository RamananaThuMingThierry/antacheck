<?php

namespace App\Repositories;

use App\Contracts\SubscriptionInterface;
use App\Enums\SubscriptionItemType;
use App\Enums\SubscriptionStatus;
use App\Models\OrganizationModule;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\SubscriptionItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubscriptionRepository implements SubscriptionInterface
{
    public function getAll(): Collection
    {
        return Subscription::query()
            ->with(['organization:id,name,code', 'plan:id,code,name', 'planPrice', 'items.module:id,code,name'])
            ->latest('id')
            ->get();
    }

    public function create(array $data): Subscription
    {
        return DB::transaction(function () use ($data): Subscription {
            $subscription = Subscription::query()->create($this->subscriptionAttributes($data));
            $this->replaceItems($subscription, $data['created_by'], $data['updated_by']);
            $this->syncOrganizationModules($subscription);

            return $this->fresh($subscription);
        });
    }

    public function update(Subscription $subscription, array $data): Subscription
    {
        return DB::transaction(function () use ($subscription, $data): Subscription {
            $previousOrganizationId = $subscription->organization_id;
            $subscription->update($this->subscriptionAttributes($data, $subscription));
            $this->replaceItems($subscription, $subscription->created_by, $data['updated_by']);
            if ($previousOrganizationId !== (int) $subscription->organization_id) {
                $this->syncOrganizationModulesForOrganization($previousOrganizationId);
            }
            $this->syncOrganizationModules($subscription);

            return $this->fresh($subscription);
        });
    }

    public function delete(Subscription $subscription): void
    {
        DB::transaction(function () use ($subscription): void {
            $organizationId = $subscription->organization_id;
            $subscription->delete();
            $this->syncOrganizationModulesForOrganization($organizationId);
        });
    }

    private function subscriptionAttributes(array $data, ?Subscription $current = null): array
    {
        $plan = Plan::query()->with('modules')->findOrFail($data['plan_id']);
        $price = ! empty($data['plan_price_id'])
            ? PlanPrice::query()->where('plan_id', $plan->id)->findOrFail($data['plan_price_id'])
            : null;
        $subtotal = $price ? (float) $price->amount : 0.0;
        $discount = (float) ($data['discount_amount'] ?? 0);
        $billingCycle = $price?->billing_cycle ?? ($data['billing_cycle'] ?? 'monthly');

        $attributes = [
            ...$data,
            'plan_name' => $plan->name,
            'billing_cycle' => $billingCycle,
            'currency' => $price?->currency ?? strtoupper($data['currency'] ?? 'MGA'),
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'total_amount' => max(0, $subtotal - $discount),
            'limits' => collect(['max_employees', 'max_users', 'max_sites', 'max_devices', 'max_cooperatives', 'max_counters'])
                ->mapWithKeys(fn (string $limit): array => [$limit => $plan->{$limit}])
                ->all(),
        ];

        if ($current === null && empty($attributes['reference'])) {
            $attributes['reference'] = 'SUB-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        }

        unset($attributes['items']);

        return $attributes;
    }

    private function replaceItems(Subscription $subscription, ?int $createdBy, ?int $updatedBy): void
    {
        $subscription->items()->get()->each->delete();
        $plan = Plan::query()->with('modules')->findOrFail($subscription->plan_id);
        $now = $subscription->started_at ?? now();

        SubscriptionItem::query()->create([
            'subscription_id' => $subscription->id,
            'item_type' => SubscriptionItemType::PLAN->value,
            'code' => $plan->code,
            'name' => $plan->name,
            'description' => $plan->description,
            'quantity' => 1,
            'unit_price' => $subscription->subtotal,
            'total_amount' => $subscription->subtotal,
            'is_included' => false,
            'is_active' => true,
            'started_at' => $now,
            'created_by' => $createdBy,
            'updated_by' => $updatedBy,
        ]);

        foreach ($plan->modules as $module) {
            SubscriptionItem::query()->create([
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
                'configuration' => ['plan_code' => $plan->code],
                'started_at' => $now,
                'created_by' => $createdBy,
                'updated_by' => $updatedBy,
            ]);
        }
    }

    private function syncOrganizationModules(Subscription $subscription): void
    {
        $this->syncOrganizationModulesForOrganization($subscription->organization_id);
    }

    private function syncOrganizationModulesForOrganization(int $organizationId): void
    {
        $runningStatuses = [SubscriptionStatus::TRIAL->value, SubscriptionStatus::ACTIVE->value, SubscriptionStatus::PAST_DUE->value];
        $requiredModuleIds = SubscriptionItem::query()
            ->whereHas('subscription', fn ($query) => $query->where('organization_id', $organizationId)->whereIn('status', $runningStatuses))
            ->where('item_type', SubscriptionItemType::MODULE->value)
            ->where('is_active', true)
            ->pluck('module_id')
            ->filter()
            ->unique()
            ->map(fn ($id): int => (int) $id)
            ->all();
        $existing = OrganizationModule::query()->where('organization_id', $organizationId)->get();

        foreach ($existing as $organizationModule) {
            $shouldEnable = in_array((int) $organizationModule->module_id, $requiredModuleIds, true);
            $organizationModule->update([
                'is_enabled' => $shouldEnable,
                'activated_at' => $shouldEnable ? ($organizationModule->activated_at ?? now()) : $organizationModule->activated_at,
                'disabled_at' => $shouldEnable ? null : ($organizationModule->disabled_at ?? now()),
            ]);
        }

        foreach (array_diff($requiredModuleIds, $existing->pluck('module_id')->map(fn ($id) => (int) $id)->all()) as $moduleId) {
            OrganizationModule::query()->create([
                'organization_id' => $organizationId,
                'module_id' => $moduleId,
                'is_enabled' => true,
                'activated_at' => now(),
            ]);
        }
    }

    private function fresh(Subscription $subscription): Subscription
    {
        return $subscription->refresh()->load(['organization:id,name,code', 'plan:id,code,name', 'planPrice', 'items.module:id,code,name']);
    }
}
