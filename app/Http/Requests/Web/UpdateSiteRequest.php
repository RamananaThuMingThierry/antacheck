<?php

namespace App\Http\Requests\Web;

use App\Enums\SiteStatus;
use App\Enums\SiteType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessOrganizationAdmin() ?? false;
    }

    public function rules(): array
    {
        $organization = $this->user()?->organizationAdminOrganization();
        $siteId = $this->route('siteId');

        return [
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('sites', 'code')->where(fn ($query) => $query->where('organization_id', $organization?->id))->ignore($siteId)],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(SiteType::class)],
            'description' => ['nullable', 'string'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'secondary_phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'region' => ['nullable', 'string', 'max:100'],
            'country' => ['required', 'string', 'size:2', 'alpha'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'timezone' => ['required', 'string', 'max:100', Rule::in(\DateTimeZone::listIdentifiers())],
            'is_main' => ['required', 'boolean'],
            'status' => ['required', Rule::enum(SiteStatus::class)],
        ];
    }
}
