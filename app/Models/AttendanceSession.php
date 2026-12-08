<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceSession extends Model
{
    protected $fillable = [
        'organization_id', 'employee_id', 'site_id', 'work_schedule_id', 'attendance_policy_id', 'work_date',
        'scheduled_start_at', 'scheduled_end_at', 'clock_in_at', 'clock_out_at', 'expected_work_minutes',
        'presence_minutes', 'break_minutes', 'worked_minutes', 'late_minutes', 'early_departure_minutes',
        'overtime_minutes', 'status', 'policy_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'scheduled_start_at' => 'datetime',
            'scheduled_end_at' => 'datetime',
            'clock_in_at' => 'datetime',
            'clock_out_at' => 'datetime',
            'policy_snapshot' => 'array',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class)->withTrashed();
    }

    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class);
    }

    public function attendancePolicy(): BelongsTo
    {
        return $this->belongsTo(AttendancePolicy::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(AttendanceEvent::class)->orderBy('occurred_at');
    }
}
