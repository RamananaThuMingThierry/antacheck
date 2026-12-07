<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Mail\InvoicePaidMail;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\PaymentMethod;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class InvoicePaymentService
{
    public function __construct(private readonly SubscriptionService $subscriptions) {}

    public function record(Organization $organization, Invoice $invoice, array $data, ?UploadedFile $proof, int $userId): Payment
    {
        $proofPath = $proof?->store('payment-proofs', 'local');

        try {
            return DB::transaction(function () use ($organization, $invoice, $data, $proofPath, $userId): Payment {
                $lockedInvoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
                if (! in_array($lockedInvoice->status, [InvoiceStatus::ISSUED->value, InvoiceStatus::PARTIALLY_PAID->value, InvoiceStatus::OVERDUE->value], true)) {
                    throw ValidationException::withMessages(['invoice' => 'This invoice cannot receive payments.']);
                }

                $remaining = (float) $lockedInvoice->remaining_amount;
                $pendingAmount = (float) Payment::query()->where('invoice_id', $lockedInvoice->id)->whereIn('status', [PaymentStatus::PENDING->value, PaymentStatus::PROCESSING->value])->sum('amount');
                if ((float) $data['amount'] + $pendingAmount > $remaining) {
                    throw ValidationException::withMessages(['amount' => 'The payment and other pending payments cannot exceed the invoice balance.']);
                }

                $method = PaymentMethod::query()->whereKey($data['payment_method_id'])->where('is_active', true)->firstOrFail();
                $reference = 'PAY-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));

                return Payment::query()->create([
                    'organization_id' => $organization->id,
                    'invoice_id' => $lockedInvoice->id,
                    'payment_method_id' => $method->id,
                    'reference' => $reference,
                    'external_reference' => $data['external_reference'] ?? null,
                    'payment_method_name' => $method->name,
                    'amount' => $data['amount'],
                    'currency' => $lockedInvoice->currency,
                    'status' => PaymentStatus::PENDING->value,
                    'payer_name' => $data['payer_name'] ?? null,
                    'payer_phone' => $data['payer_phone'] ?? null,
                    'proof_path' => $proofPath,
                    'recorded_by' => $userId,
                    'notes' => $data['notes'] ?? null,
                    'idempotency_key' => 'payment:'.$reference,
                ]);
            });
        } catch (Throwable $exception) {
            if ($proofPath) {
                Storage::disk('local')->delete($proofPath);
            }

            throw $exception;
        }
    }

    /** @return array{invoice: Invoice, became_paid: bool} */
    public function verify(Organization $organization, Invoice $invoice, Payment $payment, int $userId): array
    {
        $result = DB::transaction(function () use ($organization, $invoice, $payment, $userId): array {
            $lockedInvoice = Invoice::query()->whereKey($invoice->id)->where('organization_id', $organization->id)->lockForUpdate()->firstOrFail();
            $lockedPayment = Payment::query()->whereKey($payment->id)->where('invoice_id', $lockedInvoice->id)->lockForUpdate()->firstOrFail();
            if (! in_array($lockedInvoice->status, [InvoiceStatus::ISSUED->value, InvoiceStatus::PARTIALLY_PAID->value, InvoiceStatus::OVERDUE->value], true)) {
                throw ValidationException::withMessages(['invoice' => 'This invoice cannot receive payment verification.']);
            }
            if (! in_array($lockedPayment->status, [PaymentStatus::PENDING->value, PaymentStatus::PROCESSING->value], true)) {
                throw ValidationException::withMessages(['payment' => 'This payment has already been processed.']);
            }

            $wasPaid = $lockedInvoice->status === InvoiceStatus::PAID->value;
            $lockedPayment->update([
                'status' => PaymentStatus::VERIFIED->value,
                'paid_at' => now(),
                'verified_at' => now(),
                'verified_by' => $userId,
            ]);

            $paidAmount = (float) Payment::query()->where('invoice_id', $lockedInvoice->id)->where('status', PaymentStatus::VERIFIED->value)->sum('amount');
            $totalAmount = (float) $lockedInvoice->total_amount;
            if ($paidAmount > $totalAmount) {
                throw ValidationException::withMessages(['payment' => 'Verified payments cannot exceed the invoice total.']);
            }

            $isPaid = $paidAmount >= $totalAmount;
            $paidAt = $isPaid ? ($lockedInvoice->paid_at ?? now()) : null;
            $lockedInvoice->update([
                'paid_amount' => $paidAmount,
                'remaining_amount' => max(0, $totalAmount - $paidAmount),
                'status' => $isPaid ? InvoiceStatus::PAID->value : InvoiceStatus::PARTIALLY_PAID->value,
                'paid_at' => $paidAt,
                'updated_by' => $userId,
            ]);

            if ($isPaid && $lockedInvoice->invoice_type === 'subscription') {
                $subscription = $lockedInvoice->subscription;
                $periodStart = now();
                $months = $subscription->billing_cycle === 'yearly' ? 12 : 1;
                $periodEnd = $periodStart->copy()->addMonthsNoOverflow($months);
                $lockedInvoice->update(['period_start' => $periodStart, 'period_end' => $periodEnd]);
                $lockedInvoice->items()->update(['period_start' => $periodStart, 'period_end' => $periodEnd]);
                $this->subscriptions->activateAfterPayment($subscription->id, $periodStart, $periodEnd);
            }

            return [
                'invoice' => $lockedInvoice->refresh()->load(['subscription', 'items', 'payments']),
                'became_paid' => $isPaid && ! $wasPaid,
            ];
        });

        if ($result['became_paid']) {
            $this->sendPaidNotice($organization, $result['invoice']);
        }

        return $result;
    }

    public function reject(Invoice $invoice, Payment $payment, string $reason, int $userId): Payment
    {
        return DB::transaction(function () use ($invoice, $payment, $reason, $userId): Payment {
            $lockedInvoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $lockedPayment = Payment::query()->whereKey($payment->id)->where('invoice_id', $lockedInvoice->id)->lockForUpdate()->firstOrFail();
            if (! in_array($lockedPayment->status, [PaymentStatus::PENDING->value, PaymentStatus::PROCESSING->value], true)) {
                throw ValidationException::withMessages(['payment' => 'This payment has already been processed.']);
            }

            $lockedPayment->update([
                'status' => PaymentStatus::REJECTED->value,
                'rejected_at' => now(),
                'rejected_by' => $userId,
                'rejection_reason' => $reason,
            ]);

            return $lockedPayment->refresh();
        });
    }

    private function sendPaidNotice(Organization $organization, Invoice $invoice): void
    {
        $recipient = $invoice->billing_email ?: $organization->email;
        if (! $recipient) {
            Log::warning('Paid invoice notification skipped because the organization has no email address.', ['invoice_id' => $invoice->id, 'organization_id' => $organization->id]);

            return;
        }

        try {
            Mail::to($recipient)->send(new InvoicePaidMail($organization, $invoice));
        } catch (Throwable $exception) {
            Log::error('Unable to send paid invoice notification.', ['invoice_id' => $invoice->id, 'organization_id' => $organization->id, 'exception' => $exception->getMessage()]);
        }
    }
}
