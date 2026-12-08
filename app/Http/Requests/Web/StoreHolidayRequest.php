<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHolidayRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $organization = $user?->organizationAdminOrganization();

        return ($user?->canAccessOrganizationAdmin() ?? false)
            && $organization?->holidayCalendars()
                ->where('is_active', true)
                ->whereKey($this->route('calendarId'))
                ->exists();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'holiday_date' => [
                'required',
                'date',
                Rule::unique('holidays', 'holiday_date')->where('holiday_calendar_id', $this->route('calendarId')),
            ],
            'type' => ['required', Rule::in(['NATIONAL', 'REGIONAL', 'COMPANY'])],
            'is_paid' => ['required', 'boolean'],
            'is_working_day' => ['required', 'boolean'],
            'description' => ['nullable', 'string'],
        ];
    }
}
