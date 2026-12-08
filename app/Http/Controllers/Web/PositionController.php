<?php

namespace App\Http\Controllers\Web;

use App\Enums\PositionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StorePositionRequest;
use App\Http\Requests\Web\UpdatePositionRequest;
use App\Models\Department;
use App\Models\Organization;
use App\Models\Position;
use App\Models\Site;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class PositionController extends Controller
{
    public function index(): JsonResponse
    {
        $organization = $this->organization();

        return response()->json([
            'data' => $organization->positions()
                ->with(['site:id,code,name', 'department:id,code,name'])
                ->orderBy('site_id')
                ->orderBy('department_id')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'sites' => $organization->sites()->orderBy('name')->get(['id', 'code', 'name']),
            'departments' => $organization->departments()
                ->where('status', '!=', 'archived')
                ->orderBy('site_id')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'site_id', 'code', 'name']),
        ]);
    }

    public function store(StorePositionRequest $request): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();

        $position = DB::transaction(function () use ($organization, $request, $attributes): Position {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            Site::query()->where('organization_id', $organization->id)->lockForUpdate()->findOrFail($attributes['site_id']);
            Department::query()
                ->where('organization_id', $organization->id)
                ->where('site_id', $attributes['site_id'])
                ->lockForUpdate()
                ->findOrFail($attributes['department_id']);

            return $organization->positions()->create([
                ...$attributes,
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);
        });

        return response()->json(['data' => $position->load(['site:id,code,name', 'department:id,code,name'])], 201);
    }

    public function update(UpdatePositionRequest $request, int $positionId): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();

        $position = DB::transaction(function () use ($organization, $request, $positionId, $attributes): Position {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $position = $organization->positions()->lockForUpdate()->findOrFail($positionId);
            $hasEmployees = $this->hasEmployees($position);
            $locationChanged = (int) $attributes['site_id'] !== (int) $position->site_id
                || (int) $attributes['department_id'] !== (int) $position->department_id;

            abort_if($hasEmployees && $locationChanged, 409, 'A position assigned to employees cannot be moved to another department.');

            Site::query()->where('organization_id', $organization->id)->lockForUpdate()->findOrFail($attributes['site_id']);
            Department::query()
                ->where('organization_id', $organization->id)
                ->where('site_id', $attributes['site_id'])
                ->lockForUpdate()
                ->findOrFail($attributes['department_id']);

            $position->update([...$attributes, 'updated_by' => $request->user()->id]);

            return $position->refresh()->load(['site:id,code,name', 'department:id,code,name']);
        });

        return response()->json(['data' => $position]);
    }

    public function destroy(int $positionId): JsonResponse
    {
        $organization = $this->organization();

        DB::transaction(function () use ($organization, $positionId): void {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $position = $organization->positions()->lockForUpdate()->findOrFail($positionId);

            abort_if($this->hasEmployees($position), 409, 'A position assigned to employees cannot be archived.');

            $position->update(['status' => PositionStatus::ARCHIVED]);
            $position->delete();
        });

        return response()->json(['message' => 'Position archived.']);
    }

    private function hasEmployees(Position $position): bool
    {
        return DB::table('employees')
            ->where('position_id', $position->id)
            ->where('organization_id', $position->organization_id)
            ->whereNull('deleted_at')
            ->exists();
    }

    private function organization(): Organization
    {
        $organization = request()->user()?->organizationAdminOrganization();

        abort_if($organization === null, 403);

        return $organization;
    }
}
