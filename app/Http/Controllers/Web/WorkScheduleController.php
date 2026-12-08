<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StoreWorkScheduleRequest;
use App\Http\Requests\Web\UpdateWorkScheduleRequest;
use App\Http\Resources\WorkScheduleResource;
use App\Models\Organization;
use App\Models\WorkSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class WorkScheduleController extends Controller
{
    public function index(): JsonResponse
    {
        $organization = $this->organization();
        $schedules = $organization->workSchedules()
            ->with(['attendancePolicy:id,name,code', 'days.breaks'])
            ->orderByDesc('is_default')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => WorkScheduleResource::collection($schedules)->resolve(),
            'policies' => $organization->attendancePolicies()
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->get(['id', 'name', 'code']),
        ]);
    }

    public function store(StoreWorkScheduleRequest $request): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();
        $days = $attributes['days'];
        unset($attributes['days']);

        $schedule = DB::transaction(function () use ($organization, $attributes, $days): WorkSchedule {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);

            $hasActiveDefault = $organization->workSchedules()
                ->where('is_active', true)
                ->where('is_default', true)
                ->exists();
            $becomesDefault = (bool) $attributes['is_active']
                && ((bool) $attributes['is_default'] || ! $hasActiveDefault);

            if ($becomesDefault) {
                $organization->workSchedules()->update(['is_default' => false]);
            }

            $schedule = $organization->workSchedules()->create([
                ...$attributes,
                'is_default' => $becomesDefault,
            ]);

            $this->syncDays($schedule, $days);

            return $schedule;
        });

        return response()->json([
            'data' => WorkScheduleResource::make($schedule->load(['attendancePolicy:id,name,code', 'days.breaks']))->resolve($request),
        ], 201);
    }

    public function update(UpdateWorkScheduleRequest $request, int $scheduleId): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();
        $days = $attributes['days'];
        unset($attributes['days']);

        $schedule = DB::transaction(function () use ($organization, $attributes, $scheduleId, $days): WorkSchedule {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $schedule = $organization->workSchedules()->lockForUpdate()->findOrFail($scheduleId);
            $others = $organization->workSchedules()->whereKeyNot($schedule->id)->lockForUpdate()->get();

            $this->assertNoCurrentAssignments($organization, $schedule, ! (bool) $attributes['is_active']);

            $becomesDefault = (bool) $attributes['is_active'] && (bool) $attributes['is_default'];
            $replacement = null;

            if ($schedule->is_default && ! $becomesDefault) {
                $replacement = $others->first(fn (WorkSchedule $candidate): bool => $candidate->is_active);

                abort_if($replacement === null, 409, 'Un autre horaire actif doit être disponible avant de désactiver l’horaire par défaut.');
            } elseif (! $becomesDefault && (bool) $attributes['is_active']) {
                $hasActiveDefault = $others->contains(fn (WorkSchedule $candidate): bool => $candidate->is_active && $candidate->is_default);
                $becomesDefault = ! $hasActiveDefault;
            }

            if ($becomesDefault || $replacement !== null) {
                $organization->workSchedules()->whereKeyNot($schedule->id)->update(['is_default' => false]);
            }

            $schedule->update([
                ...$attributes,
                'is_default' => $becomesDefault,
            ]);
            $this->syncDays($schedule, $days);

            if ($replacement !== null) {
                $replacement->update(['is_default' => true]);
            }

            return $schedule->refresh()->load(['attendancePolicy:id,name,code', 'days.breaks']);
        });

        return response()->json([
            'data' => WorkScheduleResource::make($schedule)->resolve($request),
        ]);
    }

    public function destroy(int $scheduleId): JsonResponse
    {
        $organization = $this->organization();

        DB::transaction(function () use ($organization, $scheduleId): void {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $schedule = $organization->workSchedules()->lockForUpdate()->findOrFail($scheduleId);
            $this->assertNoCurrentAssignments($organization, $schedule, true);

            $replacement = null;

            if ($schedule->is_default) {
                $replacement = $organization->workSchedules()
                    ->where('id', '!=', $schedule->id)
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->lockForUpdate()
                    ->first();

                abort_if($replacement === null, 409, 'Un autre horaire actif doit être défini par défaut avant l’archivage.');
            }

            $schedule->delete();

            if ($replacement !== null) {
                $organization->workSchedules()->update(['is_default' => false]);
                $replacement->update(['is_default' => true]);
            }
        });

        return response()->json(['message' => 'Horaire archivé.']);
    }

    private function assertNoCurrentAssignments(Organization $organization, WorkSchedule $schedule, bool $beingDisabled): void
    {
        if (! $beingDisabled) {
            return;
        }

        $isAssigned = DB::table('employee_work_schedules')
            ->where('organization_id', $organization->id)
            ->where('work_schedule_id', $schedule->id)
            ->where(function ($query): void {
                $query->whereNull('effective_until')->orWhereDate('effective_until', '>=', today());
            })
            ->exists();

        abort_if($isAssigned, 409, 'Cet horaire est attribué à un employé. Modifiez d’abord son affectation.');
    }

    private function syncDays(WorkSchedule $schedule, array $days): void
    {
        $schedule->days()->delete();

        foreach ($days as $dayAttributes) {
            $breaks = $dayAttributes['breaks'] ?? [];
            unset($dayAttributes['breaks']);

            $day = $schedule->days()->create($dayAttributes);

            if ($breaks !== []) {
                $day->breaks()->createMany($breaks);
            }
        }
    }

    private function organization(): Organization
    {
        $organization = request()->user()?->organizationAdminOrganization();

        abort_if($organization === null, 403);

        return $organization;
    }
}
