<?php

namespace App\Http\Controllers\Web;

use App\Enums\OrganizationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\SaveOrganizationRequest;
use App\Models\Organization;
use App\Services\OrganizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OrganizationController extends Controller
{
    public function form(Request $request, ?Organization $organization = null): JsonResponse|Response
    {
        abort_if($organization !== null && ! $organization->isCustomer(), 404);

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $organization,
                'statuses' => OrganizationStatus::cases(),
            ], headers: ['Vary' => 'Accept']);
        }

        return response()->view('app', ['userName' => $request->user()->pseudo], headers: ['Vary' => 'Accept']);
    }

    public function index(OrganizationService $organizations): JsonResponse
    {
        return response()->json([
            'data' => $organizations->getAll()->map(static fn (Organization $organization): array => [
                ...$organization->toArray(),
                'status' => $organization->trashed() ? OrganizationStatus::ARCHIVED->value : $organization->status,
            ]),
            'statuses' => OrganizationStatus::cases(),
        ]);
    }

    public function store(SaveOrganizationRequest $request, OrganizationService $organizations): JsonResponse
    {
        $organization = $organizations->create($request->validated(), $request->user()->id);

        return response()->json(['data' => $organization], 201);
    }

    public function update(SaveOrganizationRequest $request, Organization $organization, OrganizationService $organizations): JsonResponse
    {
        return response()->json(['data' => $organizations->update($organization, $request->validated())]);
    }

    public function destroy(Organization $organization, OrganizationService $organizations): Response
    {
        $organizations->delete($organization);

        return response()->noContent();
    }

    public function restore(Organization $organization, OrganizationService $organizations): Response
    {
        $organizations->restore($organization);

        return response()->noContent();
    }

    public function forceDelete(Organization $organization, OrganizationService $organizations): Response
    {
        $organizations->forceDelete($organization);

        return response()->noContent();
    }
}
