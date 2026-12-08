<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee' => $this->whenLoaded('employee', fn () => $this->employee ? [
                'id' => $this->employee->id,
                'cardnumber' => $this->employee->cardnumber,
                'first_name' => $this->employee->first_name,
                'last_name' => $this->employee->last_name,
            ] : null),
            'site' => $this->whenLoaded('site', fn () => $this->site ? ['id' => $this->site->id, 'code' => $this->site->code, 'name' => $this->site->name] : null),
            'work_date' => $this->work_date?->toDateString(),
            'scheduled_start_at' => $this->scheduled_start_at,
            'scheduled_end_at' => $this->scheduled_end_at,
            'clock_in_at' => $this->clock_in_at,
            'clock_out_at' => $this->clock_out_at,
            'expected_work_minutes' => $this->expected_work_minutes,
            'presence_minutes' => $this->presence_minutes,
            'break_minutes' => $this->break_minutes,
            'worked_minutes' => $this->worked_minutes,
            'late_minutes' => $this->late_minutes,
            'early_departure_minutes' => $this->early_departure_minutes,
            'overtime_minutes' => $this->overtime_minutes,
            'status' => $this->status,
            'events' => $this->whenLoaded('events', fn () => $this->events->map(fn ($event): array => [
                'id' => $event->id,
                'event_type' => $event->event_type,
                'method' => $event->method,
                'source' => $event->source,
                'status' => $event->status,
                'occurred_at' => $event->occurred_at,
                'rejection_reason' => $event->rejection_reason,
            ])->values()),
        ];
    }
}
