<?php

namespace App\Http\Controllers\Web;

use App\Enums\DepartmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StoreDepartmentRequest;
use App\Http\Requests\Web\UpdateDepartmentRequest;
use App\Models\Department;
use App\Models\Organization;
use App\Models\Site;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DepartmentController extends Controller
{
    public function index(): JsonResponse
    {
        $organization = $this->organization();

        return response()->json([
            'data' => $organization->departments()
                ->with(['site:id,code,name', 'parent:id,code,name'])
                ->orderBy('site_id')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'sites' => $organization->sites()
                ->orderBy('name')
                ->get(['id', 'code', 'name']),
        ]);
    }

    public function store(StoreDepartmentRequest $request): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();

        $department = DB::transaction(function () use ($organization, $request, $attributes): Department {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            Site::query()->where('organization_id', $organization->id)->lockForUpdate()->findOrFail($attributes['site_id']);

            if (! empty($attributes['parent_id'])) {
                $organization->departments()
                    ->where('site_id', $attributes['site_id'])
                    ->lockForUpdate()
                    ->findOrFail($attributes['parent_id']);
            }

            return $organization->departments()->create([
                ...$attributes,
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);
        });

        return response()->json(['data' => $department->load(['site:id,code,name', 'parent:id,code,name'])], 201);
    }

    public function update(UpdateDepartmentRequest $request, int $departmentId): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();

        $department = DB::transaction(function () use ($organization, $request, $departmentId, $attributes): Department {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $department = $organization->departments()->lockForUpdate()->findOrFail($departmentId);

            $hasPositions = $department->positions()->exists();

            if ($department->children()->exists() && (int) $attributes['site_id'] !== (int) $department->site_id) {
                abort(409, 'A department with children cannot be moved to another site.');
            }

            if ($hasPositions && (int) $attributes['site_id'] !== (int) $department->site_id) {
                abort(409, 'A department with positions cannot be moved to another site.');
            }

            if ($attributes['status'] === DepartmentStatus::ARCHIVED->value && $department->children()->exists()) {
                abort(409, 'A department with active child departments cannot be archived.');
            }

            if ($attributes['status'] === DepartmentStatus::ARCHIVED->value && $hasPositions) {
                abort(409, 'A department with positions cannot be archived.');
            }

            $this->ensureParentIsNotDescendant($organization, $department, $attributes['parent_id'] ?? null);

            $department->update([
                ...$attributes,
                'updated_by' => $request->user()->id,
            ]);

            return $department->refresh()->load(['site:id,code,name', 'parent:id,code,name']);
        });

        return response()->json(['data' => $department]);
    }

    public function destroy(int $departmentId): JsonResponse
    {
        $organization = $this->organization();

        DB::transaction(function () use ($organization, $departmentId): void {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $department = $organization->departments()->lockForUpdate()->findOrFail($departmentId);

            abort_if($department->children()->exists(), 409, 'A department with active child departments cannot be archived.');
            abort_if($department->positions()->exists(), 409, 'A department with positions cannot be archived.');

            $department->update(['status' => DepartmentStatus::ARCHIVED]);
            $department->delete();
        });

        return response()->json(['message' => 'Department archived.']);
    }

    private function ensureParentIsNotDescendant(Organization $organization, Department $department, mixed $parentId): void
    {
        while ($parentId !== null) {
            if ((int) $parentId === (int) $department->id) {
                throw ValidationException::withMessages(['parent_id' => 'A department cannot be its own ancestor.']);
            }

            $parentId = $organization->departments()
                ->where('site_id', $department->site_id)
                ->whereKey($parentId)
                ->value('parent_id');
        }
    }

    private function organization(): Organization
    {
        $organization = request()->user()?->organizationAdminOrganization();

        abort_if($organization === null, 403);

        return $organization;
    }
}
