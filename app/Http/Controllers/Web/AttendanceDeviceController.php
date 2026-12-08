<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StoreAttendanceDeviceRequest;
use App\Http\Requests\Web\UpdateAttendanceDeviceRequest;
use App\Http\Resources\AttendanceDeviceResource;
use App\Models\AttendanceDevice;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AttendanceDeviceController extends Controller
{
    public function index(): JsonResponse
    {
        $organization = $this->organization();

        return response()->json([
            'data' => AttendanceDeviceResource::collection($organization->attendanceDevices()->with('site:id,code,name')->orderBy('name')->get())->resolve(),
            'sites' => $organization->sites()->where('status', 'active')->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(StoreAttendanceDeviceRequest $request): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();
        $attributes['status'] = $attributes['status'] ?? 'PENDING';
        $attributes['activated_at'] = $attributes['status'] === 'ACTIVE' ? now() : null;

        $device = DB::transaction(function () use ($organization, $attributes): AttendanceDevice {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);

            return $organization->attendanceDevices()->create($attributes);
        });

        return response()->json(['data' => AttendanceDeviceResource::make($device->load('site'))->resolve($request)], 201);
    }

    public function update(UpdateAttendanceDeviceRequest $request, int $deviceId): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();

        $device = DB::transaction(function () use ($organization, $attributes, $deviceId): AttendanceDevice {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $device = $organization->attendanceDevices()->lockForUpdate()->findOrFail($deviceId);
            if ($attributes['status'] === 'ACTIVE' && $device->activated_at === null) {
                $attributes['activated_at'] = now();
            }
            $device->update($attributes);

            return $device->refresh()->load('site');
        });

        return response()->json(['data' => AttendanceDeviceResource::make($device)->resolve($request)]);
    }

    public function destroy(int $deviceId): JsonResponse
    {
        $organization = $this->organization();

        DB::transaction(function () use ($organization, $deviceId): void {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $device = $organization->attendanceDevices()->lockForUpdate()->findOrFail($deviceId);
            $device->delete();
        });

        return response()->json(['message' => 'Attendance device archived.']);
    }

    private function organization(): Organization
    {
        $organization = request()->user()?->organizationAdminOrganization();

        abort_if($organization === null, 403);

        return $organization;
    }
}
