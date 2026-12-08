<?php

namespace App\Http\Requests\Web;

use App\Enums\PositionLevel;
use App\Enums\PositionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessOrganizationAdmin() ?? false;
    }

    public function rules(): array
    {
        $organizationId = $this->user()?->organizationAdminOrganization()?->id;
        $siteId = $this->input('site_id');
        $departmentId = $this->input('department_id');
        $positionId = $this->route('positionId');

        return [
            'site_id' => ['required', 'integer', Rule::exists('sites', 'id')->where('organization_id', $organizationId)->whereNull('deleted_at')],
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')->where('organization_id', $organizationId)->where('site_id', $siteId)->whereNot('status', 'archived')->whereNull('deleted_at')],
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('positions', 'code')->where('organization_id', $organizationId)->where('site_id', $siteId)->where('department_id', $departmentId)->ignore($positionId)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'responsibilities' => ['nullable', 'string'],
            'requirements' => ['nullable', 'string'],
            'level' => ['nullable', Rule::enum(PositionLevel::class)],
            'is_managerial' => ['required', 'boolean'],
            'status' => ['required', Rule::in([PositionStatus::ACTIVE->value, PositionStatus::INACTIVE->value])],
            'sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
        ];
    }
}
