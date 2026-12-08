<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceEvent extends Model
{
    protected $fillable = [
        'organization_id', 'employee_id', 'attendance_session_id', 'attendance_device_id', 'badge_id',
        'client_event_id', 'event_type', 'method', 'source', 'status', 'occurred_at', 'received_at',
        'processed_at', 'recorded_by', 'rejection_reason', 'metadata',
    ];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'received_at' => 'datetime', 'processed_at' => 'datetime', 'metadata' => 'array'];
    }

    public function attendanceDevice(): BelongsTo
    {
        return $this->belongsTo(AttendanceDevice::class);
    }

    public function attendanceSession(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class);
    }
}
