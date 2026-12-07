<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subscription extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id', 'plan_id', 'plan_price_id', 'reference', 'plan_name', 'billing_cycle',
        'currency', 'subtotal', 'discount_amount', 'total_amount', 'limits', 'status', 'started_at',
        'trial_started_at', 'trial_ends_at', 'current_period_start', 'current_period_end', 'next_billing_at',
        'grace_period_ends_at', 'auto_renew', 'cancel_at_period_end', 'suspended_at', 'suspension_reason',
        'cancelled_at', 'cancellation_reason', 'ended_at', 'notes', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2', 'discount_amount' => 'decimal:2', 'total_amount' => 'decimal:2',
        'limits' => 'array', 'started_at' => 'datetime', 'trial_started_at' => 'datetime',
        'trial_ends_at' => 'datetime', 'current_period_start' => 'datetime', 'current_period_end' => 'datetime',
        'next_billing_at' => 'datetime', 'grace_period_ends_at' => 'datetime', 'suspended_at' => 'datetime',
        'cancelled_at' => 'datetime', 'ended_at' => 'datetime', 'auto_renew' => 'boolean',
        'cancel_at_period_end' => 'boolean',
    ];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }

    public function plan(): BelongsTo { return $this->belongsTo(Plan::class); }

    public function planPrice(): BelongsTo { return $this->belongsTo(PlanPrice::class); }

    public function items(): HasMany { return $this->hasMany(SubscriptionItem::class); }

    public function invoices(): HasMany { return $this->hasMany(Invoice::class); }
}
