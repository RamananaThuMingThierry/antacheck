<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

class CopyEmployeeFromAdelyaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessOrganizationAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'cardNumber' => ['required', 'string', 'max:50', 'alpha_dash'],
        ];
    }
}
