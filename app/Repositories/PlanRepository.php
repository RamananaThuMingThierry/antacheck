<?php

namespace App\Repositories;

use App\Contracts\PlanInterface;
use App\Models\Plan;
use App\Models\PlanModule;
use App\Models\PlanPrice;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PlanRepository implements PlanInterface
{
    public function getAll(): Collection
    {
        return Plan::query()
            ->with(['prices' => fn ($query) => $query->orderByDesc('effective_from'), 'modules:id,code,name'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function getById(int $id): Plan
    {
        return Plan::query()->findOrFail($id);
    }

    public function create(array $data): Plan
    {
        return DB::transaction(function () use ($data): Plan {
            [$attributes, $prices, $moduleIds] = $this->splitData($data);
            $plan = Plan::query()->create($attributes);
            $this->syncModules($plan, $moduleIds);
            $this->syncPrices($plan, $prices);

            return $this->fresh($plan);
        });
    }

    public function update(Plan $plan, array $data): Plan
    {
        return DB::transaction(function () use ($plan, $data): Plan {
            [$attributes, $prices, $moduleIds] = $this->splitData($data);
            $plan->update($attributes);
            $this->syncModules($plan, $moduleIds);
            $this->syncPrices($plan, $prices);

            return $this->fresh($plan);
        });
    }

    public function delete(Plan $plan): void
    {
        DB::transaction(fn () => $plan->delete());
    }

    /** @return array{array<string, mixed>, array<int, array<string, mixed>>, array<int, int>} */
    private function splitData(array $data): array
    {
        $prices = $data['prices'] ?? [];
        $moduleIds = array_map('intval', $data['module_ids'] ?? []);
        unset($data['prices'], $data['module_ids']);

        return [$data, $prices, $moduleIds];
    }

    /** @param array<int, int> $moduleIds */
    private function syncModules(Plan $plan, array $moduleIds): void
    {
        $moduleIds = array_values(array_unique($moduleIds));
        $existingIds = PlanModule::query()->where('plan_id', $plan->id)->pluck('module_id')->map(fn ($id) => (int) $id)->all();

        PlanModule::query()
            ->where('plan_id', $plan->id)
            ->whereIn('module_id', array_diff($existingIds, $moduleIds))
            ->get()
            ->each
            ->delete();

        foreach (array_diff($moduleIds, $existingIds) as $moduleId) {
            PlanModule::query()->create(['plan_id' => $plan->id, 'module_id' => $moduleId]);
        }
    }

    /** @param array<int, array<string, mixed>> $prices */
    private function syncPrices(Plan $plan, array $prices): void
    {
        foreach ($prices as $attributes) {
            $key = [
                'plan_id' => $plan->id,
                'billing_cycle' => $attributes['billing_cycle'],
                'currency' => strtoupper($attributes['currency']),
                'effective_from' => $attributes['effective_from'],
            ];
            $price = PlanPrice::query()
                ->where('plan_id', $plan->id)
                ->where('billing_cycle', $key['billing_cycle'])
                ->where('currency', $key['currency'])
                ->whereDate('effective_from', $key['effective_from'])
                ->first() ?? new PlanPrice($key);
            $price->fill([
                'amount' => $attributes['amount'],
                'effective_until' => $attributes['effective_until'] ?? null,
                'is_active' => $attributes['is_active'],
                'updated_by' => $attributes['updated_by'],
            ]);
            if (! $price->exists) {
                $price->created_by = $attributes['created_by'];
            }
            $price->save();
        }
    }

    private function fresh(Plan $plan): Plan
    {
        return $plan->refresh()->load([
            'prices' => fn ($query) => $query->orderByDesc('effective_from'),
            'modules:id,code,name',
        ]);
    }
}
