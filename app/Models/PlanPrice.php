<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanPrice extends Model
{
    protected $fillable = [
        'plan_id', 'billing_cycle', 'amount', 'currency', 'effective_from', 'effective_until',
        'is_active', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2', 'effective_from' => 'datetime', 'effective_until' => 'datetime',
        'is_active' => 'boolean',
    ];
}
