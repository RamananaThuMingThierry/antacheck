<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AttendancePolicy extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'name',
        'code',
        'description',
        'late_tolerance_minutes',
        'early_departure_tolerance_minutes',
        'overtime_threshold_minutes',
        'allow_early_clock_in',
        'allow_late_clock_out',
        'allow_manual_clocking',
        'allow_multiple_sessions',
        'break_required',
        'deduct_break_duration',
        'overtime_enabled',
        'overtime_requires_approval',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'late_tolerance_minutes' => 'integer',
            'early_departure_tolerance_minutes' => 'integer',
            'overtime_threshold_minutes' => 'integer',
            'allow_early_clock_in' => 'boolean',
            'allow_late_clock_out' => 'boolean',
            'allow_manual_clocking' => 'boolean',
            'allow_multiple_sessions' => 'boolean',
            'break_required' => 'boolean',
            'deduct_break_duration' => 'boolean',
            'overtime_enabled' => 'boolean',
            'overtime_requires_approval' => 'boolean',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function workSchedules(): HasMany
    {
        return $this->hasMany(WorkSchedule::class);
    }
}
