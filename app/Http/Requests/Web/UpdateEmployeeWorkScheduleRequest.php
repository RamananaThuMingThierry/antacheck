<?php

namespace App\Http\Requests\Web;

use App\Enums\EmployeeStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeWorkScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessOrganizationAdmin() ?? false;
    }

    public function rules(): array
    {
        $organizationId = $this->user()?->organizationAdminOrganization()?->id;

        return [
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->where('organization_id', $organizationId)->whereNot('status', EmployeeStatus::TERMINATED->value)->whereNull('deleted_at')],
            'work_schedule_id' => ['required', 'integer', Rule::exists('work_schedules', 'id')->where('organization_id', $organizationId)->where('is_active', true)->whereNull('deleted_at')],
            'effective_from' => ['required', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'rotation_start_date' => ['nullable', 'date'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
