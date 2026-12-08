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
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
