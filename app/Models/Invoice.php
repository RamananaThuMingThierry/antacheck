<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = [
        'organization_id', 'subscription_id', 'invoice_number', 'invoice_type', 'billing_name',
        'billing_address', 'billing_email', 'billing_phone', 'billing_nif', 'billing_stat',
        'billing_rcs', 'issuer_snapshot', 'currency', 'subtotal', 'discount_amount', 'tax_amount',
        'total_amount', 'paid_amount', 'remaining_amount', 'status', 'period_start', 'period_end',
        'issued_at', 'due_at', 'paid_at', 'cancelled_at', 'cancellation_reason', 'pdf_path',
        'notes', 'idempotency_key', 'created_by', 'updated_by', 'cancelled_by',
    ];

    protected $casts = [
        'issuer_snapshot' => 'array',
        'period_start' => 'datetime',
        'period_end' => 'datetime',
        'issued_at' => 'datetime',
        'due_at' => 'datetime',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
