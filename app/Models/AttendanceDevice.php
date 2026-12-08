<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AttendanceDevice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id', 'site_id', 'name', 'code', 'device_identifier', 'serial_number',
        'type', 'manufacturer', 'model', 'os_version', 'app_version', 'supports_nfc',
        'supports_qr', 'offline_enabled', 'status', 'activated_at', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'supports_nfc' => 'boolean',
            'supports_qr' => 'boolean',
            'offline_enabled' => 'boolean',
            'last_seen_at' => 'datetime',
            'last_sync_at' => 'datetime',
            'activated_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(DeviceService::class);
    }

    public function attendanceEvents(): HasMany
    {
        return $this->hasMany(AttendanceEvent::class);
    }
}
