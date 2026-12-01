<?php

namespace App\Http\Requests\Api;

use App\Services\AuditLogService;
use Illuminate\Foundation\Http\FormRequest;

class AuditLogIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && app(AuditLogService::class)->canView($user);
    }

    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:200'],
            'action' => ['sometimes', 'string', 'max:100'],
            'event' => ['sometimes', 'string', 'max:100'],
            'user_id' => ['sometimes', 'integer', 'min:1'],
            'organization_id' => ['sometimes', 'integer', 'min:1'],
            'entity_type' => ['sometimes', 'string', 'max:255'],
            'entity_uuid' => ['sometimes', 'uuid'],
            'subject_type' => ['sometimes', 'string', 'max:255'],
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:from'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
