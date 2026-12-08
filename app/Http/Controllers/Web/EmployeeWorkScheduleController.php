<?php

namespace App\Http\Controllers\Web;

use App\Enums\EmployeeStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StoreEmployeeWorkScheduleRequest;
use App\Http\Requests\Web\UpdateEmployeeWorkScheduleRequest;
use App\Http\Resources\EmployeeWorkScheduleResource;
use App\Models\Employee;
use App\Models\EmployeeWorkSchedule;
use App\Models\Organization;
use App\Models\WorkSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeeWorkScheduleController extends Controller
{
    public function index(): JsonResponse
    {
        $organization = $this->organization();

        return response()->json([
            'data' => EmployeeWorkScheduleResource::collection(
                $organization->employeeWorkSchedules()
                    ->with([
                        'employee:id,organization_id,cardnumber,first_name,last_name',
                        'workSchedule:id,organization_id,name,code,type',
                        'workSchedule.days.breaks',
                    ])
                    ->orderByDesc('effective_from')
                    ->orderByDesc('id')
                    ->get()
            )->resolve(),
            'employees' => $organization->employees()
                ->whereNot('status', EmployeeStatus::TERMINATED->value)
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get(['id', 'cardnumber', 'first_name', 'last_name']),
            'schedules' => $organization->workSchedules()
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'type']),
        ]);
    }

    public function store(StoreEmployeeWorkScheduleRequest $request): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();

        $assignment = DB::transaction(function () use ($organization, $attributes, $request): EmployeeWorkSchedule {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $this->lockRelatedRecords($organization, $attributes);
            $this->assertNoOverlap($organization, $attributes);

            return $organization->employeeWorkSchedules()->create([
                ...$attributes,
                'assigned_by' => $request->user()->id,
            ]);
        });

        return response()->json([
            'data' => EmployeeWorkScheduleResource::make($assignment->load(['employee', 'workSchedule.days.breaks']))->resolve($request),
        ], 201);
    }

    public function update(UpdateEmployeeWorkScheduleRequest $request, int $assignmentId): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();

        $assignment = DB::transaction(function () use ($organization, $attributes, $assignmentId): EmployeeWorkSchedule {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $assignment = $organization->employeeWorkSchedules()->lockForUpdate()->findOrFail($assignmentId);
            $this->lockRelatedRecords($organization, $attributes);
            $this->assertNoOverlap($organization, $attributes, $assignment->id);
            $assignment->update($attributes);

            return $assignment->refresh()->load(['employee', 'workSchedule.days.breaks']);
        });

        return response()->json([
            'data' => EmployeeWorkScheduleResource::make($assignment)->resolve($request),
        ]);
    }

    private function lockRelatedRecords(Organization $organization, array $attributes): void
    {
        Employee::query()
            ->where('organization_id', $organization->id)
            ->whereNot('status', EmployeeStatus::TERMINATED->value)
            ->lockForUpdate()
            ->findOrFail($attributes['employee_id']);

        WorkSchedule::query()
            ->where('organization_id', $organization->id)
            ->where('is_active', true)
            ->lockForUpdate()
            ->findOrFail($attributes['work_schedule_id']);
    }

    private function assertNoOverlap(Organization $organization, array $attributes, ?int $exceptId = null): void
    {
        $hasOverlap = $organization->employeeWorkSchedules()
            ->where('employee_id', $attributes['employee_id'])
            ->whereDate('effective_from', '<=', $attributes['effective_until'] ?? '9999-12-31')
            ->where(function ($query) use ($attributes): void {
                $query->whereNull('effective_until')
                    ->orWhereDate('effective_until', '>=', $attributes['effective_from']);
            })
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();

        if ($hasOverlap) {
            throw ValidationException::withMessages([
                'effective_from' => 'Cet employé possède déjà une affectation sur cette période.',
            ]);
        }
    }

    private function organization(): Organization
    {
        $organization = request()->user()?->organizationAdminOrganization();

        abort_if($organization === null, 403);

        return $organization;
    }
}
