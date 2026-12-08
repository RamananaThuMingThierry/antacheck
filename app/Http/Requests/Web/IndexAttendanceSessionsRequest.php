<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexAttendanceSessionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessOrganizationAdmin() ?? false;
    }

    public function rules(): array
    {
        $organizationId = $this->user()?->organizationAdminOrganization()?->id;
        $dateToRules = ['nullable', 'date'];
        if ($this->filled('date_from')) {
            $dateToRules[] = 'after_or_equal:date_from';
        }

        return [
            'date_from' => ['nullable', 'date'],
            'date_to' => $dateToRules,
            'employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('organization_id', $organizationId)],
            'status' => ['nullable', Rule::in(['OPEN', 'ON_BREAK', 'CLOSED', 'INCOMPLETE', 'CANCELLED'])],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
