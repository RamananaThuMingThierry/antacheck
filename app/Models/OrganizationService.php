<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrganizationService extends Model
{
    protected $fillable = [
        'organization_id', 'service_id', 'is_enabled', 'activated_at', 'expires_at',
        'disabled_at', 'disabled_reason', 'activated_by', 'disabled_by',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'activated_at' => 'datetime',
            'expires_at' => 'datetime',
            'disabled_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function deviceServices(): HasMany
    {
        return $this->hasMany(DeviceService::class);
    }
}
