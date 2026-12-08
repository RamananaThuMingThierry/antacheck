<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHolidayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessOrganizationAdmin() ?? false;
    }

    public function rules(): array
    {
        $organizationId = $this->user()?->organizationAdminOrganization()?->id;
        $holidayId = $this->route('holidayId');
        $calendarId = $this->input('holiday_calendar_id');
        $calendarIsInOrganization = $this->user()?->organizationAdminOrganization()
            ?->holidayCalendars()
            ->whereKey($calendarId)
            ->exists() ?? false;
        $holidayDateRules = ['required', 'date'];

        if ($calendarIsInOrganization) {
            $holidayDateRules[] = Rule::unique('holidays', 'holiday_date')
                ->where('holiday_calendar_id', $calendarId)
                ->ignore($holidayId);
        }

        return [
            'holiday_calendar_id' => ['required', 'integer', Rule::exists('holiday_calendars', 'id')->where('organization_id', $organizationId)],
            'name' => ['required', 'string', 'max:255'],
            'holiday_date' => $holidayDateRules,
            'type' => ['required', Rule::in(['NATIONAL', 'REGIONAL', 'COMPANY'])],
            'is_paid' => ['required', 'boolean'],
            'is_working_day' => ['required', 'boolean'],
            'description' => ['nullable', 'string'],
        ];
    }
}
