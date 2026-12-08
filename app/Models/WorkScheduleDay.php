<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkScheduleDay extends Model
{
    protected $fillable = [
        'work_schedule_id',
        'day_of_week',
        'week_number',
        'is_working_day',
        'start_time',
        'end_time',
        'ends_next_day',
        'expected_work_minutes',
        'flexible_start_from',
        'flexible_start_until',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'week_number' => 'integer',
            'is_working_day' => 'boolean',
            'ends_next_day' => 'boolean',
            'expected_work_minutes' => 'integer',
        ];
    }

    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class);
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(WorkScheduleBreak::class)->orderBy('sort_order');
    }
}
