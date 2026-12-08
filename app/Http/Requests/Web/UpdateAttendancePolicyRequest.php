<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttendancePolicyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessOrganizationAdmin() ?? false;
    }

    public function rules(): array
    {
        $organizationId = $this->user()?->organizationAdminOrganization()?->id;
        $policyId = $this->route('policyId');

        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('attendance_policies', 'code')->where('organization_id', $organizationId)->ignore($policyId)],
            'description' => ['nullable', 'string'],
            'late_tolerance_minutes' => ['required', 'integer', 'between:0,65535'],
            'early_departure_tolerance_minutes' => ['required', 'integer', 'between:0,65535'],
            'overtime_threshold_minutes' => ['required', 'integer', 'between:0,65535'],
            'allow_early_clock_in' => ['required', 'boolean'],
            'allow_late_clock_out' => ['required', 'boolean'],
            'allow_manual_clocking' => ['required', 'boolean'],
            'allow_multiple_sessions' => ['required', 'boolean'],
            'break_required' => ['required', 'boolean'],
            'deduct_break_duration' => ['required', 'boolean'],
            'overtime_enabled' => ['required', 'boolean'],
            'overtime_requires_approval' => ['required', 'boolean'],
            'is_default' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
