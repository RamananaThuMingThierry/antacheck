<?php

namespace App\Http\Requests\Web;

use App\Enums\DepartmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessOrganizationAdmin() ?? false;
    }

    public function rules(): array
    {
        $organization = $this->user()?->organizationAdminOrganization();
        $organizationId = $organization?->id;
        $siteId = $this->input('site_id');

        return [
            'site_id' => ['required', 'integer', Rule::exists('sites', 'id')->where('organization_id', $organizationId)->whereNull('deleted_at')],
            'parent_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('organization_id', $organizationId)->where('site_id', $siteId)->whereNot('status', DepartmentStatus::ARCHIVED->value)->whereNull('deleted_at')],
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('departments', 'code')->where('organization_id', $organizationId)->where('site_id', $siteId)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::enum(DepartmentStatus::class)],
            'sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
        ];
    }
}
