<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessSuperAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('plans', 'code')->ignore($this->route('planId'))],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'max_employees' => ['nullable', 'integer', 'min:0'],
            'max_users' => ['nullable', 'integer', 'min:0'],
            'max_sites' => ['nullable', 'integer', 'min:0'],
            'max_devices' => ['nullable', 'integer', 'min:0'],
            'max_cooperatives' => ['nullable', 'integer', 'min:0'],
            'max_counters' => ['nullable', 'integer', 'min:0'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'is_custom' => ['required', 'boolean'],
            'is_public' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'module_ids' => ['present', 'array'],
            'module_ids.*' => ['integer', Rule::exists('modules', 'id')->whereNull('deleted_at')],
            'prices' => ['present', 'array'],
            'prices.*.billing_cycle' => ['required', Rule::in(['monthly', 'yearly'])],
            'prices.*.amount' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'prices.*.currency' => ['required', 'string', 'size:3', 'alpha', 'uppercase'],
            'prices.*.effective_from' => ['required', 'date'],
            'prices.*.effective_until' => ['nullable', 'date', 'after:prices.*.effective_from'],
            'prices.*.is_active' => ['required', 'boolean'],
        ];
    }
}
