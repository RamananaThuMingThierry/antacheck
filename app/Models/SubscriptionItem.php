<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionItem extends Model
{
    protected $fillable = [
        'subscription_id', 'module_id', 'item_type', 'code', 'name', 'description', 'quantity',
        'unit_price', 'total_amount', 'is_included', 'is_active', 'configuration', 'started_at',
        'ended_at', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'quantity' => 'integer', 'unit_price' => 'decimal:2', 'total_amount' => 'decimal:2',
        'is_included' => 'boolean', 'is_active' => 'boolean', 'configuration' => 'array',
        'started_at' => 'datetime', 'ended_at' => 'datetime',
    ];

    public function subscription(): BelongsTo { return $this->belongsTo(Subscription::class); }

    public function module(): BelongsTo { return $this->belongsTo(Module::class); }
}
