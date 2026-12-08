<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'module_id', 'code', 'name', 'description', 'icon', 'supports_web',
        'supports_mobile', 'requires_device', 'identification_methods',
        'requires_approval', 'is_active', 'sort_order', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'supports_web' => 'boolean',
        'supports_mobile' => 'boolean',
        'requires_device' => 'boolean',
        'identification_methods' => 'array',
        'requires_approval' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function organizationServices(): HasMany
    {
        return $this->hasMany(OrganizationService::class);
    }
}
