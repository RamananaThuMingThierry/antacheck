<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrganizationOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessSuperAdmin() ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)->where('is_public', true)->whereNull('deleted_at')],
            'billing_cycle' => ['required', Rule::in(['monthly', 'yearly'])],
            'plan_price_id' => ['nullable', 'integer', Rule::exists('plan_prices', 'id')->where('plan_id', $this->input('plan_id'))->where('billing_cycle', $this->input('billing_cycle'))->where('is_active', true)],
            'modules' => ['present', 'array'],
            'modules.*.module_id' => ['required', 'integer', 'distinct', Rule::exists('modules', 'id')->where('is_active', true)->where('is_core', false)->whereNull('deleted_at')],
            'modules.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'modules.*.service_ids' => ['present', 'array'],
            'modules.*.service_ids.*' => ['integer', 'distinct', Rule::exists('services', 'id')->where('is_active', true)->whereNull('deleted_at')],
        ];
    }
}
