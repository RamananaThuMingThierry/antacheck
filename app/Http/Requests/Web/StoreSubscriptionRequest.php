<?php

namespace App\Http\Requests\Web;

use App\Enums\OrganizationType;
use App\Enums\SubscriptionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubscriptionRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->canAccessSuperAdmin() ?? false; }

    public function rules(): array
    {
        return [
            'organization_id' => ['required', 'integer', Rule::exists('organizations', 'id')->where('type', OrganizationType::CUSTOMER->value)->whereNull('deleted_at')],
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'plan_price_id' => ['nullable', 'integer', Rule::exists('plan_prices', 'id')->where('plan_id', $this->input('plan_id'))],
            'billing_cycle' => ['required', Rule::in(['monthly', 'yearly'])],
            'currency' => ['nullable', 'string', 'size:3', 'alpha', 'uppercase'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::enum(SubscriptionStatus::class)],
            'started_at' => ['nullable', 'date'],
            'trial_started_at' => ['nullable', 'date'],
            'trial_ends_at' => ['nullable', 'date', 'after_or_equal:trial_started_at'],
            'current_period_start' => ['nullable', 'date'],
            'current_period_end' => ['nullable', 'date', 'after_or_equal:current_period_start'],
            'next_billing_at' => ['nullable', 'date'],
            'grace_period_ends_at' => ['nullable', 'date'],
            'auto_renew' => ['required', 'boolean'],
            'cancel_at_period_end' => ['required', 'boolean'],
            'suspended_at' => ['nullable', 'date'],
            'suspension_reason' => ['nullable', 'string', 'max:5000'],
            'cancelled_at' => ['nullable', 'date'],
            'cancellation_reason' => ['nullable', 'string', 'max:5000'],
            'ended_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
