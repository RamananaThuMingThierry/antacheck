<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttendanceDeviceServicesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessOrganizationAdmin() ?? false;
    }

    public function rules(): array
    {
        $organizationId = $this->user()?->organizationAdminOrganization()?->id;

        return [
            'services' => ['required', 'array', 'max:100'],
            'services.*.organization_service_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('organization_services', 'id')->where('organization_id', $organizationId)->where('is_enabled', true),
            ],
            'services.*.is_assigned' => ['required', 'boolean'],
            'services.*.is_active' => ['required', 'boolean'],
            'services.*.settings' => ['nullable', 'array'],
        ];
    }
}
