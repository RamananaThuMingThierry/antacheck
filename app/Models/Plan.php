<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Plan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'name', 'description', 'max_employees', 'max_users', 'max_sites',
        'max_devices', 'max_cooperatives', 'max_counters', 'trial_days', 'is_custom',
        'is_public', 'is_active', 'sort_order', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'max_employees' => 'integer', 'max_users' => 'integer', 'max_sites' => 'integer',
        'max_devices' => 'integer', 'max_cooperatives' => 'integer', 'max_counters' => 'integer',
        'trial_days' => 'integer', 'is_custom' => 'boolean', 'is_public' => 'boolean',
        'is_active' => 'boolean', 'sort_order' => 'integer',
    ];

    public function prices(): HasMany
    {
        return $this->hasMany(PlanPrice::class);
    }

    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(Module::class, 'plan_modules')->withTimestamps();
    }
}
