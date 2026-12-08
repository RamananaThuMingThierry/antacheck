<?php

namespace App\Http\Controllers\Web;

use App\Enums\EmployeeStatus;
use App\Exceptions\AdelyaImageImportException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StoreEmployeeRequest;
use App\Http\Requests\Web\UpdateEmployeeRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\Position;
use App\Models\Site;
use App\Models\Subscription;
use App\Services\AdelyaImageImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class EmployeeController extends Controller
{
    public function index(): JsonResponse
    {
        $organization = $this->organization();

        return response()->json([
            'data' => $organization->employees()
                ->with([
                    'site:id,code,name',
                    'department:id,code,name',
                    'position:id,code,name',
                    'manager:id,cardnumber,first_name,last_name',
                ])
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get(),
            'sites' => $organization->sites()->orderBy('name')->get(['id', 'code', 'name']),
            'departments' => $organization->departments()
                ->whereNot('status', 'archived')
                ->orderBy('site_id')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'site_id', 'code', 'name']),
            'positions' => $organization->positions()
                ->whereNot('status', 'archived')
                ->orderBy('site_id')
                ->orderBy('department_id')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'site_id', 'department_id', 'code', 'name']),
            'managers' => $organization->employees()
                ->where('status', EmployeeStatus::ACTIVE->value)
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get(['id', 'cardnumber', 'first_name', 'last_name']),
        ]);
    }

    public function store(StoreEmployeeRequest $request, AdelyaImageImportService $adelyaImages): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();
        $photo = $attributes['photo'] ?? null;
        $adelyaImageUrl = $attributes['adelya_image_url'] ?? null;
        unset($attributes['photo'], $attributes['adelya_image_url']);

        try {
            $photoPath = $photo?->storePublicly("employees/{$organization->id}", 'public')
                ?? ($adelyaImageUrl ? $adelyaImages->import($adelyaImageUrl, $organization->id) : null);
        } catch (AdelyaImageImportException) {
            throw ValidationException::withMessages([
                'photo' => 'La photo Adelya n’a pas pu être importée. Choisissez une photo manuellement ou réessayez.',
            ]);
        }

        try {
            $employee = DB::transaction(function () use ($organization, $request, $attributes, $photoPath): Employee {
                Organization::query()->lockForUpdate()->findOrFail($organization->id);
                Site::query()->where('organization_id', $organization->id)->lockForUpdate()->findOrFail($attributes['site_id']);
                Department::query()
                    ->where('organization_id', $organization->id)
                    ->where('site_id', $attributes['site_id'])
                    ->whereNot('status', 'archived')
                    ->lockForUpdate()
                    ->findOrFail($attributes['department_id']);
                Position::query()
                    ->where('organization_id', $organization->id)
                    ->where('site_id', $attributes['site_id'])
                    ->where('department_id', $attributes['department_id'])
                    ->whereNot('status', 'archived')
                    ->lockForUpdate()
                    ->findOrFail($attributes['position_id']);

                if (! empty($attributes['manager_id'])) {
                    $organization->employees()->where('status', EmployeeStatus::ACTIVE->value)->lockForUpdate()->findOrFail($attributes['manager_id']);
                }

                $this->assertEmployeeCapacity($organization, $attributes['status']);

                return $organization->employees()->create([
                    ...$attributes,
                    'photo' => $photoPath,
                    'created_by' => $request->user()->id,
                    'updated_by' => $request->user()->id,
                ]);
            });
        } catch (Throwable $exception) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }

            throw $exception;
        }

        return response()->json(['data' => $employee->load($this->employeeRelations())], 201);
    }

    public function update(UpdateEmployeeRequest $request, int $employeeId): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();
        $photo = $attributes['photo'] ?? null;
        $removePhoto = (bool) ($attributes['remove_photo'] ?? false);
        unset($attributes['photo'], $attributes['remove_photo']);
        $photoPath = $photo?->store("employees/{$organization->id}", 'public');
        $previousPhotoPath = $organization->employees()->whereKey($employeeId)->value('photo');

        try {
            $employee = DB::transaction(function () use ($organization, $request, $employeeId, $attributes, $photoPath, $removePhoto): Employee {
                Organization::query()->lockForUpdate()->findOrFail($organization->id);
                $employee = $organization->employees()->lockForUpdate()->findOrFail($employeeId);
                $this->ensureManagerIsNotDescendant($organization, $employee, $attributes['manager_id'] ?? null);

                if ($employee->status === EmployeeStatus::TERMINATED && $attributes['status'] !== EmployeeStatus::TERMINATED->value) {
                    $this->assertEmployeeCapacity($organization, $attributes['status']);
                }

                if (! empty($attributes['manager_id'])) {
                    $organization->employees()->where('status', EmployeeStatus::ACTIVE->value)->lockForUpdate()->findOrFail($attributes['manager_id']);
                }

                Site::query()->where('organization_id', $organization->id)->lockForUpdate()->findOrFail($attributes['site_id']);
                Department::query()
                    ->where('organization_id', $organization->id)
                    ->where('site_id', $attributes['site_id'])
                    ->whereNot('status', 'archived')
                    ->lockForUpdate()
                    ->findOrFail($attributes['department_id']);
                Position::query()
                    ->where('organization_id', $organization->id)
                    ->where('site_id', $attributes['site_id'])
                    ->where('department_id', $attributes['department_id'])
                    ->whereNot('status', 'archived')
                    ->lockForUpdate()
                    ->findOrFail($attributes['position_id']);

                $photoChanges = $photoPath ? ['photo' => $photoPath] : ($removePhoto ? ['photo' => null] : []);
                $employee->update([...$attributes, ...$photoChanges, 'updated_by' => $request->user()->id]);

                return $employee->refresh()->load($this->employeeRelations());
            });
        } catch (Throwable $exception) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }

            throw $exception;
        }

        if ($previousPhotoPath && ($photoPath || $removePhoto)) {
            Storage::disk('public')->delete($previousPhotoPath);
        }

        return response()->json(['data' => $employee]);
    }

    public function destroy(int $employeeId): JsonResponse
    {
        $organization = $this->organization();

        DB::transaction(function () use ($organization, $employeeId): void {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $employee = $organization->employees()->lockForUpdate()->findOrFail($employeeId);
            abort_if(
                $employee->badgeAssignments()->whereNull('revoked_at')->exists(),
                409,
                'Revoke the active badge assignment before archiving this employee.',
            );
            $replacementManagerId = $employee->manager_id;

            if ($replacementManagerId !== null && ! $organization->employees()
                ->whereKey($replacementManagerId)
                ->where('status', EmployeeStatus::ACTIVE->value)
                ->exists()) {
                $replacementManagerId = null;
            }

            $employee->reports()->update(['manager_id' => $replacementManagerId]);
            $employee->delete();
        });

        return response()->json(['message' => 'Employee archived.']);
    }

    private function assertEmployeeCapacity(Organization $organization, string $status): void
    {
        if ($status === EmployeeStatus::TERMINATED->value) {
            return;
        }

        $subscription = Subscription::query()
            ->where('organization_id', $organization->id)
            ->whereIn('status', ['trial', 'active', 'past_due'])
            ->where(fn ($query) => $query->whereNull('current_period_end')->orWhere('current_period_end', '>=', now()))
            ->latest('id')
            ->first();
        $employeeLimit = data_get($subscription?->limits, 'max_employees');
        $employeeCount = $organization->employees()->whereNot('status', EmployeeStatus::TERMINATED->value)->count();

        abort_if($employeeLimit !== null && $employeeCount >= (int) $employeeLimit, 409, 'The active plan employee limit has been reached.');
    }

    /** @return array<string, array<int, string>> */
    private function employeeRelations(): array
    {
        return [
            'site:id,code,name',
            'department:id,code,name',
            'position:id,code,name',
            'manager:id,cardnumber,first_name,last_name',
        ];
    }

    private function ensureManagerIsNotDescendant(Organization $organization, Employee $employee, mixed $managerId): void
    {
        $visited = [];

        while ($managerId !== null) {
            $managerId = (int) $managerId;

            if ($managerId === (int) $employee->id) {
                throw ValidationException::withMessages(['manager_id' => 'An employee cannot be their own manager or report.']);
            }

            if (isset($visited[$managerId])) {
                break;
            }

            $visited[$managerId] = true;
            $managerId = $organization->employees()->whereKey($managerId)->value('manager_id');
        }
    }

    private function organization(): Organization
    {
        $organization = request()->user()?->organizationAdminOrganization();

        abort_if($organization === null, 403);

        return $organization;
    }
}
