<?php

namespace App\Http\Requests\Web;

use App\Http\Requests\Web\Concerns\ValidatesWorkScheduleDays;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWorkScheduleRequest extends FormRequest
{
    use ValidatesWorkScheduleDays;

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
            'days' => ['required', 'array', 'min:7', 'max:364'],
            'days.*.day_of_week' => ['required', 'integer', 'between:1,7'],
            'days.*.week_number' => ['required', 'integer', 'between:1,52'],
            'days.*.is_working_day' => ['required', 'boolean'],
            'days.*.start_time' => ['nullable', 'date_format:H:i'],
            'days.*.end_time' => ['nullable', 'date_format:H:i'],
            'days.*.ends_next_day' => ['required', 'boolean'],
            'days.*.expected_work_minutes' => ['required', 'integer', 'between:0,65535'],
            'days.*.flexible_start_from' => ['nullable', 'date_format:H:i'],
            'days.*.flexible_start_until' => ['nullable', 'date_format:H:i'],
            'days.*.breaks' => ['nullable', 'array', 'max:10'],
            'days.*.breaks.*.name' => ['required', 'string', 'max:255'],
            'days.*.breaks.*.type' => ['required', Rule::in(['FIXED', 'FLEXIBLE'])],
            'days.*.breaks.*.start_time' => ['nullable', 'date_format:H:i'],
            'days.*.breaks.*.end_time' => ['nullable', 'date_format:H:i'],
            'days.*.breaks.*.ends_next_day' => ['required', 'boolean'],
            'days.*.breaks.*.duration_minutes' => ['required', 'integer', 'between:1,65535'],
            'days.*.breaks.*.is_paid' => ['required', 'boolean'],
            'days.*.breaks.*.is_mandatory' => ['required', 'boolean'],
            'days.*.breaks.*.sort_order' => ['required', 'integer', 'between:0,65535'],
        ];
    }
}
