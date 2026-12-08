<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendancePolicyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'late_tolerance_minutes' => $this->late_tolerance_minutes,
            'early_departure_tolerance_minutes' => $this->early_departure_tolerance_minutes,
            'overtime_threshold_minutes' => $this->overtime_threshold_minutes,
            'allow_early_clock_in' => $this->allow_early_clock_in,
            'allow_late_clock_out' => $this->allow_late_clock_out,
            'allow_manual_clocking' => $this->allow_manual_clocking,
            'allow_multiple_sessions' => $this->allow_multiple_sessions,
            'break_required' => $this->break_required,
            'deduct_break_duration' => $this->deduct_break_duration,
            'overtime_enabled' => $this->overtime_enabled,
            'overtime_requires_approval' => $this->overtime_requires_approval,
            'is_default' => $this->is_default,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
