<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StoreServiceRequest;
use App\Http\Requests\Web\UpdateServiceRequest;
use App\Models\Module;
use App\Services\ServiceService;
use Illuminate\Http\JsonResponse;

class ServiceController extends Controller
{
    public function index(ServiceService $services): JsonResponse
    {
        return response()->json([
            'data' => $services->getAll(),
            'modules' => Module::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(StoreServiceRequest $request, ServiceService $services): JsonResponse
    {
        return response()->json(['data' => $services->create($request->validated())], 201);
    }

    public function update(UpdateServiceRequest $request, int $serviceId, ServiceService $services): JsonResponse
    {
        return response()->json(['data' => $services->update($serviceId, $request->validated())]);
    }

    public function destroy(int $serviceId, ServiceService $services): JsonResponse
    {
        $services->delete($serviceId);

        return response()->json(['message' => 'Service deleted.']);
    }
}
