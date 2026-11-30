<?php

namespace App\Http\Requests\Api;

use App\Services\AuditLogService;
use Illuminate\Foundation\Http\FormRequest;

class AuditLogShowRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && app(AuditLogService::class)->canView($user);
    }

    public function rules(): array
    {
        return [];
    }
}
