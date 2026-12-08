<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkScheduleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'attendance_policy_id' => $this->attendance_policy_id,
            'attendance_policy' => $this->whenLoaded('attendancePolicy', fn () => $this->attendancePolicy ? [
                'id' => $this->attendancePolicy->id,
                'name' => $this->attendancePolicy->name,
                'code' => $this->attendancePolicy->code,
            ] : null),
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'type' => $this->type,
            'timezone' => $this->timezone,
            'weekly_work_minutes' => $this->weekly_work_minutes,
            'is_default' => $this->is_default,
            'is_active' => $this->is_active,
            'days' => $this->whenLoaded('days', fn () => $this->days->map(fn ($day): array => [
                'id' => $day->id,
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
                    'id' => $break->id,
                    'name' => $break->name,
                    'type' => $break->type,
                    'start_time' => $break->start_time ? substr((string) $break->start_time, 0, 5) : null,
                    'end_time' => $break->end_time ? substr((string) $break->end_time, 0, 5) : null,
                    'ends_next_day' => $break->ends_next_day,
                    'duration_minutes' => $break->duration_minutes,
                    'is_paid' => $break->is_paid,
                    'is_mandatory' => $break->is_mandatory,
                    'sort_order' => $break->sort_order,
                ])->values(),
            ])->values()),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
