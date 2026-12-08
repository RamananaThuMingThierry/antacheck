<?php

namespace App\Http\Controllers\Web;

use App\Enums\EmployeeStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\AssignBadgeRequest;
use App\Http\Requests\Web\RevokeBadgeRequest;
use App\Http\Requests\Web\StoreBadgeRequest;
use App\Http\Requests\Web\UpdateBadgeRequest;
use App\Http\Resources\BadgeResource;
use App\Models\Badge;
use App\Models\Employee;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BadgeController extends Controller
{
    public function index(): JsonResponse
    {
        $organization = $this->organization();

        return response()->json([
            'data' => BadgeResource::collection($organization->badges()
                ->with('activeAssignment.employee:id,organization_id,cardnumber,first_name,last_name')
                ->orderByDesc('created_at')
                ->get())->resolve(),
            'employees' => $organization->employees()
                ->where('status', EmployeeStatus::ACTIVE->value)
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get(['id', 'cardnumber', 'first_name', 'last_name']),
        ]);
    }

    public function store(StoreBadgeRequest $request): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();
        $qrToken = in_array($attributes['type'], ['QR_CODE', 'HYBRID'], true) ? Str::random(64) : null;

        $badge = DB::transaction(function () use ($organization, $attributes, $qrToken): Badge {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);

            return $organization->badges()->create([
                ...$attributes,
                'qr_token_hash' => $qrToken === null ? null : hash('sha256', $qrToken),
                'status' => 'AVAILABLE',
            ]);
        });

        return response()->json([
            'data' => [
                ...BadgeResource::make($badge->load('activeAssignment.employee'))->resolve($request),
                'qr_token' => $qrToken,
            ],
        ], 201);
    }

    public function update(UpdateBadgeRequest $request, int $badgeId): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();

        [$badge, $qrToken] = DB::transaction(function () use ($organization, $attributes, $badgeId): array {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $badge = $organization->badges()->lockForUpdate()->findOrFail($badgeId);
            $badge->load('activeAssignment');
            $identifiersChanged = $badge->type !== $attributes['type']
                || $badge->card_number !== ($attributes['card_number'] ?? null)
                || $badge->nfc_uid !== ($attributes['nfc_uid'] ?? null);

            abort_if($identifiersChanged && $badge->activeAssignment !== null, 409, 'Révoquez l’affectation active avant de modifier les identifiants du badge.');

            $qrToken = null;
            $qrType = in_array($attributes['type'], ['QR_CODE', 'HYBRID'], true);
            $needsNewQrToken = $qrType && ($badge->qr_token_hash === null || $badge->type !== $attributes['type']);

            if ($needsNewQrToken) {
                $qrToken = Str::random(64);
            }

            $badge->update([
                ...$attributes,
                'qr_token_hash' => $qrType
                    ? ($qrToken === null ? $badge->qr_token_hash : hash('sha256', $qrToken))
                    : null,
            ]);

            return [$badge->refresh()->load('activeAssignment.employee'), $qrToken];
        });

        return response()->json([
            'data' => [
                ...BadgeResource::make($badge)->resolve($request),
                'qr_token' => $qrToken,
            ],
        ]);
    }

    public function assign(AssignBadgeRequest $request, int $badgeId): JsonResponse
    {
        $organization = $this->organization();
        $employeeId = $request->validated('employee_id');

        $badge = DB::transaction(function () use ($organization, $employeeId, $request, $badgeId): Badge {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $badge = $organization->badges()->lockForUpdate()->findOrFail($badgeId);
            $employee = Employee::query()
                ->where('organization_id', $organization->id)
                ->where('status', EmployeeStatus::ACTIVE->value)
                ->lockForUpdate()
                ->findOrFail($employeeId);

            abort_if($badge->status !== 'AVAILABLE', 409, 'Ce badge n’est pas disponible.');
            abort_if($badge->expires_at !== null && $badge->expires_at->isPast(), 409, 'Ce badge est expiré.');

            $hasEmployeeBadge = $organization->employeeBadges()
                ->where('employee_id', $employee->id)
                ->whereNull('revoked_at')
                ->exists();
            abort_if($hasEmployeeBadge, 409, 'Cet employé possède déjà un badge actif.');

            $hasActiveAssignment = $badge->employeeAssignments()->whereNull('revoked_at')->exists();
            abort_if($hasActiveAssignment, 409, 'Ce badge possède déjà une affectation active.');

            $badge->employeeAssignments()->create([
                'organization_id' => $organization->id,
                'employee_id' => $employee->id,
                'assigned_at' => now(),
                'assigned_by' => $request->user()->id,
            ]);
            $badge->update([
                'status' => 'ASSIGNED',
                'activated_at' => $badge->activated_at ?? now(),
            ]);

            return $badge->refresh()->load('activeAssignment.employee');
        });

        return response()->json(['data' => BadgeResource::make($badge)->resolve($request)]);
    }

    public function revoke(RevokeBadgeRequest $request, int $assignmentId): JsonResponse
    {
        $organization = $this->organization();

        $badge = DB::transaction(function () use ($organization, $request, $assignmentId): Badge {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $assignment = $organization->employeeBadges()->lockForUpdate()->findOrFail($assignmentId);
            abort_if($assignment->revoked_at !== null, 409, 'Cette affectation de badge est déjà révoquée.');

            $assignment->update([
                'revoked_at' => now(),
                'revoked_by' => $request->user()->id,
                'revocation_reason' => $request->validated('revocation_reason'),
            ]);

            $badge = $organization->badges()->lockForUpdate()->findOrFail($assignment->badge_id);
            if ($badge->status === 'ASSIGNED') {
                $badge->update([
                    'status' => $badge->expires_at !== null && $badge->expires_at->isPast() ? 'EXPIRED' : 'AVAILABLE',
                ]);
            }

            return $badge->refresh()->load('activeAssignment.employee');
        });

        return response()->json(['data' => BadgeResource::make($badge)->resolve($request)]);
    }

    public function destroy(int $badgeId): JsonResponse
    {
        $organization = $this->organization();

        DB::transaction(function () use ($organization, $badgeId): void {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $badge = $organization->badges()->lockForUpdate()->findOrFail($badgeId);
            abort_if($badge->employeeAssignments()->whereNull('revoked_at')->exists(), 409, 'Révoquez l’affectation active avant d’archiver ce badge.');
            $badge->delete();
        });

        return response()->json(['message' => 'Badge archivé.']);
    }

    private function organization(): Organization
    {
        $organization = request()->user()?->organizationAdminOrganization();

        abort_if($organization === null, 403);

        return $organization;
    }
}
