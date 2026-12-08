<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\IndexAttendanceSessionsRequest;
use App\Http\Resources\AttendanceSessionResource;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;

class AttendanceSessionController extends Controller
{
    public function index(IndexAttendanceSessionsRequest $request): JsonResponse
    {
        $organization = $this->organization();
        $filters = $request->validated();
        $sessions = $organization->attendanceSessions()
            ->whereHas('employee', fn ($query) => $query->where('organization_id', $organization->id))
            ->with([
                'employee:id,organization_id,cardnumber,first_name,last_name',
                'site:id,code,name',
                'events:id,attendance_session_id,event_type,method,source,status,occurred_at,rejection_reason',
            ])
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('work_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('work_date', '<=', $date))
            ->when($filters['employee_id'] ?? null, fn ($query, $employeeId) => $query->where('employee_id', $employeeId))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('work_date')
            ->orderByDesc('clock_in_at')
            ->paginate(30)
            ->withQueryString();

        return response()->json([
            'data' => AttendanceSessionResource::collection($sessions->getCollection())->resolve($request),
            'meta' => [
                'current_page' => $sessions->currentPage(),
                'last_page' => $sessions->lastPage(),
                'per_page' => $sessions->perPage(),
                'total' => $sessions->total(),
            ],
            'employees' => $organization->employees()->withTrashed()
                ->orderBy('last_name')->orderBy('first_name')
                ->get(['id', 'cardnumber', 'first_name', 'last_name'])
                ->map(fn ($employee): array => [
                    'id' => $employee->id,
                    'cardnumber' => $employee->cardnumber,
                    'name' => trim($employee->first_name.' '.$employee->last_name),
                ]),
        ]);
    }

    private function organization(): Organization
    {
        $organization = request()->user()?->organizationAdminOrganization();

        abort_if($organization === null, 403);

        return $organization;
    }
}
