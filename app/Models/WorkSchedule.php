<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkSchedule extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'attendance_policy_id',
        'name',
        'code',
        'description',
        'type',
        'timezone',
        'weekly_work_minutes',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'weekly_work_minutes' => 'integer',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function attendancePolicy(): BelongsTo
    {
        return $this->belongsTo(AttendancePolicy::class);
    }

    public function days(): HasMany
    {
        return $this->hasMany(WorkScheduleDay::class)
            ->orderBy('week_number')
            ->orderBy('day_of_week');
    }

    public function employeeAssignments(): HasMany
    {
        return $this->hasMany(EmployeeWorkSchedule::class);
    }
}
