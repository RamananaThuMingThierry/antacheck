<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StoreModuleRequest;
use App\Http\Requests\Web\UpdateModuleRequest;
use App\Services\ModuleService;
use Illuminate\Http\JsonResponse;

class ModuleController extends Controller
{
    public function index(ModuleService $modules): JsonResponse
    {
        return response()->json(['data' => $modules->getAll()]);
    }

    public function store(StoreModuleRequest $request, ModuleService $modules): JsonResponse
    {
        return response()->json(['data' => $modules->create($request->validated())], 201);
    }

    public function update(UpdateModuleRequest $request, int $moduleId, ModuleService $modules): JsonResponse
    {
        return response()->json(['data' => $modules->update($moduleId, $request->validated())]);
    }

    public function destroy(int $moduleId, ModuleService $modules): JsonResponse
    {
        $modules->delete($moduleId);

        return response()->json(['message' => 'Module deleted.']);
    }
}
