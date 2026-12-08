<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWorkScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessOrganizationAdmin() ?? false;
    }

    public function rules(): array
    {
        $organizationId = $this->user()?->organizationAdminOrganization()?->id;
        $scheduleId = $this->route('scheduleId');

        return [
            'attendance_policy_id' => ['nullable', 'integer', Rule::exists('attendance_policies', 'id')->where('organization_id', $organizationId)->where('is_active', true)->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('work_schedules', 'code')->where('organization_id', $organizationId)->ignore($scheduleId)],
            'description' => ['nullable', 'string'],
            'type' => ['required', Rule::in(['FIXED', 'FLEXIBLE', 'ROTATING'])],
            'timezone' => ['required', 'string', 'timezone'],
            'weekly_work_minutes' => ['nullable', 'integer', 'between:0,10080'],
            'is_default' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
