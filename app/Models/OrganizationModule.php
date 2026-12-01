<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrganizationModule extends Model
{
    protected $fillable = [
        'organization_id', 'module_id', 'is_enabled', 'activated_at', 'expires_at',
        'disabled_at', 'disabled_reason', 'activated_by', 'disabled_by',
    ];

    protected $casts = [
        'is_enabled' => 'boolean', 'activated_at' => 'datetime', 'expires_at' => 'datetime',
        'disabled_at' => 'datetime',
    ];
}
