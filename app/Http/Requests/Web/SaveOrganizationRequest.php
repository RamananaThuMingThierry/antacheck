<?php

namespace App\Http\Requests\Web;

use App\Enums\OrganizationStatus;
use App\Models\Organization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveOrganizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organization = $this->route('organization');

        abort_if($organization !== null && ! $organization->isCustomer(), 404);

        return true;
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input('code');

        if ($this->isMethod('post') && $this->input('slug') === null && is_string($code)) {
            $this->merge(['slug' => Str::slug($code)]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $organization = $this->route('organization');
        $required = $organization === null ? ['required'] : ['sometimes', 'required'];

        return [
            'code' => [...$required, 'string', 'max:50', 'regex:/\A[A-Za-z0-9][A-Za-z0-9_-]*\z/', Rule::unique(Organization::class)->ignore($organization)],
            'name' => [...$required, 'string', 'max:150'],
            'slug' => [...$required, 'string', 'max:255', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', Rule::unique(Organization::class)->ignore($organization)],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
            'nif' => ['nullable', 'string', 'max:50'],
            'stat' => ['nullable', 'string', 'max:50'],
            'rcs' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'secondary_phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:5000'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['sometimes', 'required', 'string', 'size:2', 'alpha:ascii', 'uppercase'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'timezone' => ['sometimes', 'required', 'timezone:all'],
            'currency' => ['sometimes', 'required', 'string', 'size:3', 'alpha:ascii', 'uppercase'],
            'status' => ['sometimes', 'required', Rule::enum(OrganizationStatus::class)],
        ];
    }
}
