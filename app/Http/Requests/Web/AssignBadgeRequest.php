<?php

namespace App\Http\Requests\Web;

use App\Enums\EmployeeStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignBadgeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessOrganizationAdmin() ?? false;
    }

    public function rules(): array
    {
        $organizationId = $this->user()?->organizationAdminOrganization()?->id;

        return [
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->where('organization_id', $organizationId)->where('status', EmployeeStatus::ACTIVE->value)->whereNull('deleted_at')],
        ];
    }
}
