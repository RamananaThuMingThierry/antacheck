<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StorePlanRequest;
use App\Http\Requests\Web\UpdatePlanRequest;
use App\Models\Module;
use App\Services\PlanService;
use Illuminate\Http\JsonResponse;

class PlanController extends Controller
{
    public function index(PlanService $plans): JsonResponse
    {
        return response()->json([
            'data' => $plans->getAll(),
            'modules' => Module::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'code', 'name', 'is_active']),
        ]);
    }

    public function store(StorePlanRequest $request, PlanService $plans): JsonResponse
    {
        return response()->json(['data' => $plans->create($request->validated())], 201);
    }

    public function update(UpdatePlanRequest $request, int $planId, PlanService $plans): JsonResponse
    {
        return response()->json(['data' => $plans->update($planId, $request->validated())]);
    }

    public function destroy(int $planId, PlanService $plans): JsonResponse
    {
        $plans->delete($planId);

        return response()->json(['message' => 'Plan deleted.']);
    }
}
