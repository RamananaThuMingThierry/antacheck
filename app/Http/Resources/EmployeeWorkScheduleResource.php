<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeWorkScheduleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'employee' => $this->whenLoaded('employee', fn () => $this->employee ? [
                'id' => $this->employee->id,
                'cardnumber' => $this->employee->cardnumber,
                'first_name' => $this->employee->first_name,
                'last_name' => $this->employee->last_name,
            ] : null),
            'work_schedule_id' => $this->work_schedule_id,
            'work_schedule' => $this->whenLoaded('workSchedule', fn () => $this->workSchedule ? [
                'id' => $this->workSchedule->id,
                'name' => $this->workSchedule->name,
                'code' => $this->workSchedule->code,
                'type' => $this->workSchedule->type,
                'days' => $this->workSchedule->relationLoaded('days')
                    ? $this->workSchedule->days->map(fn ($day): array => [
                        'day_of_week' => $day->day_of_week,
                        'week_number' => $day->week_number,
                        'is_working_day' => $day->is_working_day,
                        'start_time' => $day->start_time ? substr((string) $day->start_time, 0, 5) : null,
                        'end_time' => $day->end_time ? substr((string) $day->end_time, 0, 5) : null,
                        'ends_next_day' => $day->ends_next_day,
                        'expected_work_minutes' => $day->expected_work_minutes,
                        'flexible_start_from' => $day->flexible_start_from ? substr((string) $day->flexible_start_from, 0, 5) : null,
                        'flexible_start_until' => $day->flexible_start_until ? substr((string) $day->flexible_start_until, 0, 5) : null,
                        'breaks' => $day->breaks->map(fn ($break): array => [
                            'name' => $break->name,
                            'duration_minutes' => $break->duration_minutes,
                            'is_paid' => $break->is_paid,
                        ])->values(),
                    ])->values()
                    : [],
            ] : null),
            'effective_from' => $this->effective_from?->toDateString(),
            'effective_until' => $this->effective_until?->toDateString(),
            'rotation_start_date' => $this->rotation_start_date?->toDateString(),
            'reason' => $this->reason,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
