<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkScheduleBreak extends Model
{
    protected $fillable = [
        'work_schedule_day_id',
        'name',
        'type',
        'start_time',
        'end_time',
        'ends_next_day',
        'duration_minutes',
        'is_paid',
        'is_mandatory',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'ends_next_day' => 'boolean',
            'duration_minutes' => 'integer',
            'is_paid' => 'boolean',
            'is_mandatory' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function workScheduleDay(): BelongsTo
    {
        return $this->belongsTo(WorkScheduleDay::class);
    }
}
