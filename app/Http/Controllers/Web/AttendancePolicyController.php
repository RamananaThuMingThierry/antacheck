<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StoreAttendancePolicyRequest;
use App\Http\Requests\Web\UpdateAttendancePolicyRequest;
use App\Http\Resources\AttendancePolicyResource;
use App\Models\AttendancePolicy;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AttendancePolicyController extends Controller
{
    public function index(): JsonResponse
    {
        $organization = $this->organization();
        $policies = $organization->attendancePolicies()
            ->orderByDesc('is_default')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => AttendancePolicyResource::collection($policies)->resolve(),
        ]);
    }

    public function store(StoreAttendancePolicyRequest $request): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();
        $policy = DB::transaction(function () use ($organization, $attributes): AttendancePolicy {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);

            $hasActiveDefault = $organization->attendancePolicies()
                ->where('is_active', true)
                ->where('is_default', true)
                ->exists();
            $becomesDefault = (bool) $attributes['is_active']
                && ((bool) $attributes['is_default'] || ! $hasActiveDefault);

            if ($becomesDefault) {
                $organization->attendancePolicies()->update(['is_default' => false]);
            }

            return $organization->attendancePolicies()->create([
                ...$attributes,
                'is_default' => $becomesDefault,
            ]);
        });

        return response()->json([
            'data' => AttendancePolicyResource::make($policy)->resolve($request),
        ], 201);
    }

    public function update(UpdateAttendancePolicyRequest $request, int $policyId): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();

        $policy = DB::transaction(function () use ($organization, $attributes, $policyId): AttendancePolicy {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $policy = $organization->attendancePolicies()->lockForUpdate()->findOrFail($policyId);
            $otherPolicies = $organization->attendancePolicies()
                ->whereKeyNot($policy->id)
                ->lockForUpdate()
                ->get();

            $this->assertNotUsedByActiveSchedule($organization, $policy, ! (bool) $attributes['is_active']);

            $becomesDefault = (bool) $attributes['is_active'] && (bool) $attributes['is_default'];
            $replacement = null;

            if ($policy->is_default && ! $becomesDefault) {
                $replacement = $otherPolicies->first(fn (AttendancePolicy $candidate): bool => $candidate->is_active);

                abort_if($replacement === null, 409, 'Une autre règle active doit être disponible avant de désactiver la règle par défaut.');
            } elseif (! $becomesDefault && (bool) $attributes['is_active']) {
                $hasActiveDefault = $otherPolicies->contains(fn (AttendancePolicy $candidate): bool => $candidate->is_active && $candidate->is_default);
                $becomesDefault = ! $hasActiveDefault;
            }

            if ($becomesDefault || $replacement !== null) {
                $organization->attendancePolicies()
                    ->whereKeyNot($policy->id)
                    ->update(['is_default' => false]);
            }

            $policy->update([
                ...$attributes,
                'is_default' => $becomesDefault,
            ]);

            if ($replacement !== null) {
                $replacement->update(['is_default' => true]);
            }

            return $policy->refresh();
        });

        return response()->json([
            'data' => AttendancePolicyResource::make($policy)->resolve($request),
        ]);
    }

    public function destroy(int $policyId): JsonResponse
    {
        $organization = $this->organization();

        DB::transaction(function () use ($organization, $policyId): void {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $policy = $organization->attendancePolicies()->lockForUpdate()->findOrFail($policyId);

            $this->assertNotUsedByActiveSchedule($organization, $policy, true);

            $replacement = null;

            if ($policy->is_default) {
                $replacement = $organization->attendancePolicies()
                    ->where('id', '!=', $policy->id)
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->lockForUpdate()
                    ->first();

                abort_if($replacement === null, 409, 'Une autre règle active doit être définie par défaut avant l’archivage.');
            }

            $policy->delete();

            if ($replacement !== null) {
                $organization->attendancePolicies()->update(['is_default' => false]);
                $replacement->update(['is_default' => true]);
            }
        });

        return response()->json(['message' => 'Règle de pointage archivée.']);
    }

    private function assertNotUsedByActiveSchedule(Organization $organization, AttendancePolicy $policy, bool $beingDisabled): void
    {
        if (! $beingDisabled) {
            return;
        }

        $isUsed = DB::table('work_schedules')
            ->where('organization_id', $organization->id)
            ->where('attendance_policy_id', $policy->id)
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->exists();

        abort_if($isUsed, 409, 'Cette règle est utilisée par un horaire actif. Modifiez d’abord l’horaire associé.');
    }

    private function organization(): Organization
    {
        $organization = request()->user()?->organizationAdminOrganization();

        abort_if($organization === null, 403);

        return $organization;
    }
}
