<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\UpdateAttendanceDeviceServicesRequest;
use App\Models\AttendanceDevice;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AttendanceDeviceServiceController extends Controller
{
    public function index(int $deviceId): JsonResponse
    {
        $organization = $this->organization();
        $device = $organization->attendanceDevices()->findOrFail($deviceId);
        $eligibleServices = $organization->organizationServices()
            ->where('is_enabled', true)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->whereHas('service', fn ($query) => $query->where('is_active', true)->where('requires_device', true))
            ->with('service:id,module_id,code,name,description,requires_device', 'service.module:id,name')
            ->orderBy('id')
            ->get();
        $assigned = $device->services()->get()->keyBy('organization_service_id');

        return response()->json([
            'data' => $eligibleServices->map(function ($organizationService) use ($assigned): array {
                $deviceService = $assigned->get($organizationService->id);

                return [
                    'organization_service_id' => $organizationService->id,
                    'service' => [
                        'code' => $organizationService->service->code,
                        'name' => $organizationService->service->name,
                        'description' => $organizationService->service->description,
                        'module' => $organizationService->service->module?->name,
                    ],
                    'is_assigned' => $deviceService !== null,
                    'is_active' => $deviceService?->is_active ?? true,
                    'settings' => $deviceService?->settings ?? [],
                ];
            })->values(),
        ]);
    }

    public function update(UpdateAttendanceDeviceServicesRequest $request, int $deviceId): JsonResponse
    {
        $organization = $this->organization();
        $services = $request->validated('services');

        $device = DB::transaction(function () use ($organization, $services, $deviceId): AttendanceDevice {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $device = $organization->attendanceDevices()->lockForUpdate()->findOrFail($deviceId);
            $eligibleServices = $organization->organizationServices()
                ->where('is_enabled', true)
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->whereHas('service', fn ($query) => $query->where('is_active', true)->where('requires_device', true))
                ->pluck('id')
                ->all();
            $submittedIds = collect($services)->pluck('organization_service_id')->all();

            abort_if(array_diff($submittedIds, $eligibleServices) !== [], 422, 'One or more selected services are no longer available to this organization.');

            $device->services()->whereNotIn('organization_service_id', $submittedIds)->delete();

            foreach ($services as $service) {
                if (! $service['is_assigned']) {
                    $device->services()->where('organization_service_id', $service['organization_service_id'])->delete();

                    continue;
                }

                $device->services()->updateOrCreate(
                    ['organization_service_id' => $service['organization_service_id']],
                    ['is_active' => $service['is_active'], 'settings' => $service['settings'] ?? null],
                );
            }

            return $device;
        });

        return response()->json(['message' => 'Device services updated.', 'device_id' => $device->id]);
    }

    private function organization(): Organization
    {
        $organization = request()->user()?->organizationAdminOrganization();

        abort_if($organization === null, 403);

        return $organization;
    }
}
