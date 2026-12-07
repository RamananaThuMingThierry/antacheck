<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id', 'subscription_item_id', 'module_id', 'item_type', 'code', 'name', 'description',
        'quantity', 'unit_price', 'subtotal', 'discount_amount', 'tax_rate', 'tax_amount', 'total_amount',
        'period_start', 'period_end', 'metadata', 'sort_order',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'period_start' => 'datetime',
        'period_end' => 'datetime',
        'metadata' => 'array',
        'sort_order' => 'integer',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
