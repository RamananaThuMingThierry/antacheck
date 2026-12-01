<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessSuperAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'module_id' => ['required', 'integer', Rule::exists('modules', 'id')->whereNull('deleted_at')],
            'code' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('services', 'code')->ignore($this->route('serviceId'))],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'icon' => ['nullable', 'string', 'max:100'],
            'supports_web' => ['required', 'boolean'],
            'supports_mobile' => ['required', 'boolean'],
            'requires_device' => ['required', 'boolean'],
            'identification_methods' => ['nullable', 'array'],
            'identification_methods.*' => ['string', Rule::in(['NFC', 'QR_CODE', 'PIN', 'BIOMETRIC'])],
            'requires_approval' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ];
    }
}
