<?php

namespace App\Repositories;

use App\Contracts\SubscriptionInterface;
use App\Enums\SubscriptionItemType;
use App\Enums\SubscriptionStatus;
use App\Models\OrganizationModule;
use App\Models\Module;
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
            $this->replaceItems($subscription, $data['created_by'], $data['updated_by'], $data['items'] ?? []);
            $this->syncOrganizationModules($subscription);

            return $this->fresh($subscription);
        });
    }

    public function update(Subscription $subscription, array $data): Subscription
    {
        return DB::transaction(function () use ($subscription, $data): Subscription {
            $data['items'] ??= $subscription->items()->where('item_type', SubscriptionItemType::ADDON->value)->where('is_active', true)->get()->map(fn (SubscriptionItem $item): array => [
                'module_id' => $item->module_id,
                'unit_price' => $item->unit_price,
                'quantity' => $item->quantity,
                'service_ids' => $item->configuration['service_ids'] ?? [],
            ])->all();
            $previousOrganizationId = $subscription->organization_id;
            $subscription->update($this->subscriptionAttributes($data, $subscription));
            $this->replaceItems($subscription, $subscription->created_by, $data['updated_by'], $data['items']);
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

    public function activateAfterPayment(Subscription $subscription, \DateTimeInterface $paidAt, \DateTimeInterface $periodEnd): Subscription
    {
        return DB::transaction(function () use ($subscription, $paidAt, $periodEnd): Subscription {
            $subscription->update([
                'status' => 'active',
                'started_at' => $subscription->started_at ?? $paidAt,
                'current_period_start' => $paidAt,
                'current_period_end' => $periodEnd,
                'next_billing_at' => $periodEnd,
            ]);
            $this->syncOrganizationModules($subscription);

            return $this->fresh($subscription);
        });
    }

    private function subscriptionAttributes(array $data, ?Subscription $current = null): array
    {
        $plan = Plan::query()->with('modules')->findOrFail($data['plan_id']);
        $price = ! empty($data['plan_price_id'])
            ? PlanPrice::query()->where('plan_id', $plan->id)->findOrFail($data['plan_price_id'])
            : null;
        $planSubtotal = $price ? (float) $price->amount : 0.0;
        $addonSubtotal = collect($data['items'] ?? [])->sum(fn (array $item): float => (float) ($item['unit_price'] ?? 0) * (int) ($item['quantity'] ?? 1));
        $subtotal = $planSubtotal + $addonSubtotal;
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

    private function replaceItems(Subscription $subscription, ?int $createdBy, ?int $updatedBy, array $addons = []): void
    {
        foreach ($subscription->items()->get() as $existingItem) {
            $isReferencedByInvoice = DB::table('invoice_items')->where('subscription_item_id', $existingItem->id)->exists();
            if ($isReferencedByInvoice) {
                $existingItem->update(['is_active' => false, 'ended_at' => now(), 'updated_by' => $updatedBy]);
            } else {
                $existingItem->delete();
            }
        }
        $plan = Plan::query()->with('modules')->findOrFail($subscription->plan_id);
        $now = $subscription->started_at ?? now();
        $addonTotal = collect($addons)->sum(fn (array $addon): float => (float) ($addon['unit_price'] ?? 0) * (int) ($addon['quantity'] ?? 1));
        $planAmount = max(0, (float) $subscription->subtotal - $addonTotal);

        SubscriptionItem::query()->create([
            'subscription_id' => $subscription->id,
            'item_type' => SubscriptionItemType::PLAN->value,
            'code' => $plan->code,
            'name' => $plan->name,
            'description' => $plan->description,
            'quantity' => 1,
            'unit_price' => $planAmount,
            'total_amount' => $planAmount,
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

        foreach ($addons as $addon) {
            $module = Module::query()->findOrFail($addon['module_id']);
            $quantity = (int) ($addon['quantity'] ?? 1);
            SubscriptionItem::query()->create([
                'subscription_id' => $subscription->id,
                'module_id' => $module->id,
                'item_type' => SubscriptionItemType::ADDON->value,
                'code' => $module->code,
                'name' => $module->name,
                'description' => $module->description,
                'quantity' => $quantity,
                'unit_price' => $addon['unit_price'],
                'total_amount' => (float) $addon['unit_price'] * $quantity,
                'is_included' => false,
                'is_active' => true,
                'configuration' => ['service_ids' => $addon['service_ids'] ?? []],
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
            ->whereIn('item_type', [SubscriptionItemType::MODULE->value, SubscriptionItemType::ADDON->value])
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

        $serviceItems = SubscriptionItem::query()
            ->whereHas('subscription', fn ($query) => $query->where('organization_id', $organizationId)->whereIn('status', $runningStatuses))
            ->whereIn('item_type', [SubscriptionItemType::MODULE->value, SubscriptionItemType::ADDON->value])
            ->where('is_active', true)
            ->get(['module_id', 'configuration']);
        $serviceIdsByModule = [];
        foreach ($serviceItems as $item) {
            foreach ($item->configuration['service_ids'] ?? [] as $serviceId) {
                $serviceIdsByModule[(int) $item->module_id][] = (int) $serviceId;
            }
        }
        $selectedServiceIds = collect($serviceIdsByModule)->flatten()->unique()->values()->all();
        $validServices = DB::table('services')->whereIn('id', $selectedServiceIds)->where('is_active', true)->get(['id', 'module_id']);
        $requiredServiceIds = [];
        foreach ($validServices as $service) {
            if (in_array((int) $service->id, $serviceIdsByModule[(int) $service->module_id] ?? [], true)) {
                $requiredServiceIds[] = (int) $service->id;
            }
        }

        $existingServices = DB::table('organization_services')->where('organization_id', $organizationId)->get()->keyBy('service_id');
        $now = now();
        foreach ($requiredServiceIds as $serviceId) {
            $existingService = $existingServices->get($serviceId);
            DB::table('organization_services')->updateOrInsert(
                ['organization_id' => $organizationId, 'service_id' => $serviceId],
                ['is_enabled' => true, 'activated_at' => $existingService?->is_enabled ? $existingService->activated_at : $now, 'expires_at' => null, 'disabled_at' => null, 'disabled_reason' => null, 'disabled_by' => null, 'updated_at' => $now, 'created_at' => $existingService?->created_at ?? $now],
            );
        }
        DB::table('organization_services')->where('organization_id', $organizationId)->where('is_enabled', true)->whereNotIn('service_id', $requiredServiceIds ?: [0])->update(['is_enabled' => false, 'disabled_at' => $now, 'disabled_reason' => 'Subscription no longer enables this service', 'updated_at' => $now]);
    }

    private function fresh(Subscription $subscription): Subscription
    {
        return $subscription->refresh()->load(['organization:id,name,code', 'plan:id,code,name', 'planPrice', 'items.module:id,code,name']);
    }
}
