<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateBadgeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessOrganizationAdmin() ?? false;
    }

    public function rules(): array
    {
        $organizationId = $this->user()?->organizationAdminOrganization()?->id;
        $badgeId = $this->route('badgeId');

        return [
            'type' => ['required', Rule::in(['NFC', 'QR_CODE', 'HYBRID'])],
            'card_number' => ['nullable', 'string', 'max:255', Rule::unique('badges', 'card_number')->where('organization_id', $organizationId)->whereNull('deleted_at')->ignore($badgeId)],
            'nfc_uid' => ['nullable', 'string', 'max:255', Rule::unique('badges', 'nfc_uid')->where('organization_id', $organizationId)->whereNull('deleted_at')->ignore($badgeId)],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $type = $this->input('type');

            if (in_array($type, ['NFC', 'HYBRID'], true) && blank($this->input('nfc_uid'))) {
                $validator->errors()->add('nfc_uid', 'L’identifiant NFC est obligatoire pour ce type de badge.');
            }

            if ($type === 'HYBRID' && blank($this->input('card_number'))) {
                $validator->errors()->add('card_number', 'Le numéro de carte est obligatoire pour un badge hybride.');
            }
        });
    }
}
