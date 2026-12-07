<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'organization_id', 'invoice_id', 'payment_method_id', 'reference', 'external_reference',
        'payment_method_name', 'amount', 'currency', 'status', 'payer_name', 'payer_phone',
        'proof_path', 'paid_at', 'verified_at', 'verified_by', 'rejected_at', 'rejected_by',
        'rejection_reason', 'cancelled_at', 'cancelled_by', 'recorded_by', 'notes', 'metadata',
        'idempotency_key',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'verified_at' => 'datetime',
        'rejected_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }

    public function paymentMethod(): BelongsTo { return $this->belongsTo(PaymentMethod::class); }
}
