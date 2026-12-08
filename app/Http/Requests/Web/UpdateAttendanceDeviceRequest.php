<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttendanceDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessOrganizationAdmin() ?? false;
    }

    public function rules(): array
    {
        $organizationId = $this->user()?->organizationAdminOrganization()?->id;
        $deviceId = $this->route('deviceId');

        return [
            'site_id' => ['nullable', Rule::exists('sites', 'id')->where('organization_id', $organizationId)->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:100', Rule::unique('attendance_devices', 'code')->where('organization_id', $organizationId)->ignore($deviceId)],
            'device_identifier' => ['required', 'string', 'max:255', Rule::unique('attendance_devices', 'device_identifier')->ignore($deviceId)],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in(['TPE', 'TABLET', 'SMARTPHONE'])],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'os_version' => ['nullable', 'string', 'max:100'],
            'app_version' => ['nullable', 'string', 'max:100'],
            'supports_nfc' => ['sometimes', 'boolean'],
            'supports_qr' => ['sometimes', 'boolean'],
            'offline_enabled' => ['sometimes', 'boolean'],
            'status' => ['required', Rule::in(['PENDING', 'ACTIVE', 'BLOCKED', 'INACTIVE'])],
        ];
    }
}
