<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvoiceService
{
    public function generateForSubscription(Organization $organization, Subscription $subscription): Invoice
    {
        return DB::transaction(function () use ($organization, $subscription): Invoice {
            $lockedSubscription = Subscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            $idempotencyKey = "subscription:{$lockedSubscription->id}:initial-invoice";
            $invoice = Invoice::query()->where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();

            if ($invoice && in_array($invoice->status, [InvoiceStatus::PAID->value, InvoiceStatus::CANCELLED->value], true)) {
                return $invoice->load('items');
            }

            $now = now();
            $paidAmount = (float) ($invoice?->paid_amount ?? 0);
            $totalAmount = (float) $lockedSubscription->total_amount;
            $remainingAmount = max(0, $totalAmount - $paidAmount);
            $status = $remainingAmount <= 0
                ? InvoiceStatus::PAID->value
                : ($paidAmount > 0 ? InvoiceStatus::PARTIALLY_PAID->value : InvoiceStatus::ISSUED->value);
            $attributes = [
                'organization_id' => $organization->id,
                'subscription_id' => $lockedSubscription->id,
                'invoice_number' => $invoice?->invoice_number ?? $this->newInvoiceNumber(),
                'invoice_type' => 'subscription',
                'billing_name' => $organization->legal_name ?: $organization->name,
                'billing_address' => $organization->address,
                'billing_email' => $organization->email,
                'billing_phone' => $organization->phone,
                'billing_nif' => $organization->nif,
                'billing_stat' => $organization->stat,
                'billing_rcs' => $organization->rcs,
                'issuer_snapshot' => ['name' => config('app.name')],
                'currency' => $lockedSubscription->currency,
                'subtotal' => $lockedSubscription->subtotal,
                'discount_amount' => $lockedSubscription->discount_amount,
                'tax_amount' => 0,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'remaining_amount' => $remainingAmount,
                'status' => $status,
                'period_start' => $lockedSubscription->current_period_start,
                'period_end' => $lockedSubscription->current_period_end,
                'issued_at' => $invoice?->issued_at ?? $now,
                'due_at' => $invoice?->due_at ?? $now->copy()->addDays(7),
                'paid_at' => $status === InvoiceStatus::PAID->value ? ($invoice?->paid_at ?? $now) : null,
                'idempotency_key' => $idempotencyKey,
                'created_by' => $invoice?->created_by ?? auth()->id(),
                'updated_by' => auth()->id(),
            ];

            $invoice ??= new Invoice;
            $invoice->fill($attributes);
            $invoice->save();
            $invoice->items()->delete();

            foreach ($lockedSubscription->items()->where('is_active', true)->orderBy('id')->get() as $sortOrder => $item) {
                $subtotal = (float) $item->unit_price * (int) $item->quantity;
                $invoice->items()->create([
                    'subscription_item_id' => $item->id,
                    'module_id' => $item->module_id,
                    'item_type' => $item->item_type,
                    'code' => $item->code,
                    'name' => $item->name,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'subtotal' => $subtotal,
                    'discount_amount' => 0,
                    'tax_rate' => 0,
                    'tax_amount' => 0,
                    'total_amount' => $item->total_amount,
                    'period_start' => $lockedSubscription->current_period_start,
                    'period_end' => $lockedSubscription->current_period_end,
                    'metadata' => $item->configuration,
                    'sort_order' => $sortOrder,
                ]);
            }

            return $invoice->load('items');
        });
    }

    /** @param array<int, int> $moduleIds */
    public function generateAddonInvoice(Organization $organization, Subscription $subscription, array $moduleIds): Invoice
    {
        return DB::transaction(function () use ($organization, $subscription, $moduleIds): Invoice {
            $lockedSubscription = Subscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            $invoice = Invoice::query()
                ->where('subscription_id', $lockedSubscription->id)
                ->where('invoice_type', InvoiceType::ADDON->value)
                ->whereIn('status', [InvoiceStatus::ISSUED->value, InvoiceStatus::PARTIALLY_PAID->value, InvoiceStatus::OVERDUE->value])
                ->latest('id')
                ->lockForUpdate()
                ->first();
            $invoicedModuleIds = $invoice
                ? $invoice->items()->pluck('module_id')->filter()->map(fn ($id): int => (int) $id)->all()
                : [];
            $moduleIds = array_values(array_unique([...$invoicedModuleIds, ...$moduleIds]));
            $items = $lockedSubscription->items()
                ->where('is_active', true)
                ->where('item_type', 'addon')
                ->whereIn('module_id', $moduleIds)
                ->orderBy('id')
                ->get();
            $total = (float) $items->sum('total_amount');
            $now = now();
            $paidAmount = (float) ($invoice?->paid_amount ?? 0);
            $remainingAmount = max(0, $total - $paidAmount);
            $dueAt = $invoice?->due_at ?? $now->copy()->addDays(7);
            $status = $remainingAmount <= 0
                ? InvoiceStatus::PAID->value
                : ($paidAmount > 0 ? InvoiceStatus::PARTIALLY_PAID->value : ($dueAt->isPast() ? InvoiceStatus::OVERDUE->value : InvoiceStatus::ISSUED->value));
            $invoice ??= new Invoice;
            $invoice->fill([
                'organization_id' => $organization->id,
                'subscription_id' => $lockedSubscription->id,
                'invoice_number' => $invoice->invoice_number ?? $this->newInvoiceNumber(),
                'invoice_type' => InvoiceType::ADDON->value,
                'billing_name' => $organization->legal_name ?: $organization->name,
                'billing_address' => $organization->address,
                'billing_email' => $organization->email,
                'billing_phone' => $organization->phone,
                'billing_nif' => $organization->nif,
                'billing_stat' => $organization->stat,
                'billing_rcs' => $organization->rcs,
                'issuer_snapshot' => ['name' => config('app.name')],
                'currency' => $lockedSubscription->currency,
                'subtotal' => $total,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'total_amount' => $total,
                'paid_amount' => $paidAmount,
                'remaining_amount' => $remainingAmount,
                'status' => $status,
                'period_start' => $lockedSubscription->current_period_start,
                'period_end' => $lockedSubscription->current_period_end,
                'issued_at' => $invoice->issued_at ?? $now,
                'due_at' => $dueAt,
                'paid_at' => $status === InvoiceStatus::PAID->value ? ($invoice->paid_at ?? $now) : null,
                'idempotency_key' => $invoice->idempotency_key ?? "subscription:{$lockedSubscription->id}:addon:".Str::ulid(),
                'created_by' => $invoice->created_by ?? auth()->id(),
                'updated_by' => auth()->id(),
            ]);
            $invoice->save();
            $invoice->items()->delete();

            foreach ($items as $sortOrder => $item) {
                $subtotal = (float) $item->unit_price * (int) $item->quantity;
                $invoice->items()->create([
                    'subscription_item_id' => $item->id,
                    'module_id' => $item->module_id,
                    'item_type' => $item->item_type,
                    'code' => $item->code,
                    'name' => $item->name,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'subtotal' => $subtotal,
                    'discount_amount' => 0,
                    'tax_rate' => 0,
                    'tax_amount' => 0,
                    'total_amount' => $item->total_amount,
                    'period_start' => $lockedSubscription->current_period_start,
                    'period_end' => $lockedSubscription->current_period_end,
                    'metadata' => $item->configuration,
                    'sort_order' => $sortOrder,
                ]);
            }

            return $invoice->load('items');
        });
    }

    private function newInvoiceNumber(): string
    {
        return 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));
    }
}
