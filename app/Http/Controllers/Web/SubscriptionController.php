<?php

namespace App\Http\Controllers\Web;

use App\Enums\OrganizationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StoreSubscriptionRequest;
use App\Http\Requests\Web\UpdateSubscriptionRequest;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;

class SubscriptionController extends Controller
{
    public function index(SubscriptionService $subscriptions): JsonResponse
    {
        return response()->json([
            'data' => $subscriptions->getAll(),
            'organizations' => Organization::query()->where('type', OrganizationType::CUSTOMER->value)->orderBy('name')->get(['id', 'code', 'name']),
            'plans' => Plan::query()->where('is_active', true)->with(['prices' => fn ($query) => $query->where('is_active', true)->orderByDesc('effective_from'), 'modules:id,code,name'])->orderBy('sort_order')->get(['id', 'code', 'name', 'trial_days', 'max_employees', 'max_users', 'max_sites', 'max_devices', 'max_cooperatives', 'max_counters']),
        ]);
    }

    public function prices(int $planId): JsonResponse
    {
        $plan = Plan::query()->findOrFail($planId);

        return response()->json(['data' => PlanPrice::query()->where('plan_id', $plan->id)->where('is_active', true)->orderByDesc('effective_from')->get()]);
    }

    public function store(StoreSubscriptionRequest $request, SubscriptionService $subscriptions): JsonResponse
    {
        return response()->json(['data' => $subscriptions->create($request->validated())], 201);
    }

    public function update(UpdateSubscriptionRequest $request, int $subscriptionId, SubscriptionService $subscriptions): JsonResponse
    {
        return response()->json(['data' => $subscriptions->update($subscriptionId, $request->validated())]);
    }

    public function destroy(int $subscriptionId, SubscriptionService $subscriptions): JsonResponse
    {
        $subscriptions->delete($subscriptionId);

        return response()->json(['message' => 'Subscription deleted.']);
    }
}
