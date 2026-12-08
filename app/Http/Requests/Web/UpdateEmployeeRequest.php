<?php

namespace App\Http\Requests\Web;

use App\Enums\EmployeeStatus;
use App\Enums\Gender;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends FormRequest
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
        $employeeId = $this->route('employeeId');

        return [
            'site_id' => ['required', 'integer', Rule::exists('sites', 'id')->where('organization_id', $organizationId)->whereNull('deleted_at')],
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')->where('organization_id', $organizationId)->where('site_id', $siteId)->whereNot('status', 'archived')->whereNull('deleted_at')],
            'position_id' => ['required', 'integer', Rule::exists('positions', 'id')->where('organization_id', $organizationId)->where('site_id', $siteId)->where('department_id', $departmentId)->whereNot('status', 'archived')->whereNull('deleted_at')],
            'manager_id' => ['nullable', 'integer', Rule::notIn([$employeeId]), Rule::exists('employees', 'id')->where('organization_id', $organizationId)->where('status', EmployeeStatus::ACTIVE->value)->whereNull('deleted_at')],
            'cardnumber' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('employees', 'cardnumber')->where('organization_id', $organizationId)->ignore($employeeId)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_photo' => ['nullable', 'boolean'],
            'first_name' => ['required', 'string', 'max:150'],
            'last_name' => ['required', 'string', 'max:150'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'birth_place' => ['nullable', 'string', 'max:150'],
            'nationality' => ['nullable', 'string', 'size:2', 'alpha'],
            'cin' => ['nullable', 'string', 'max:50'],
            'cin_issued_at' => ['nullable', 'date', 'before_or_equal:today'],
            'cin_issued_place' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:255'],
            'personal_email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'secondary_phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'region' => ['nullable', 'string', 'max:100'],
            'country' => ['required', 'string', 'size:2', 'alpha'],
            'hired_at' => ['required', 'date'],
            'terminated_at' => ['nullable', 'required_if:status,terminated', 'date', 'after_or_equal:hired_at'],
            'termination_reason' => ['nullable', 'string'],
            'status' => ['required', Rule::enum(EmployeeStatus::class)],
            'notes' => ['nullable', 'string'],
        ];
    }
}
