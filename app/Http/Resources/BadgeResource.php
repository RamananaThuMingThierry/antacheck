<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BadgeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'card_number' => $this->card_number,
            'nfc_uid' => $this->nfc_uid,
            'type' => $this->type,
            'status' => $this->status,
            'activated_at' => $this->activated_at,
            'expires_at' => $this->expires_at,
            'blocked_at' => $this->blocked_at,
            'notes' => $this->notes,
            'active_assignment' => $this->whenLoaded('activeAssignment', fn () => $this->activeAssignment ? [
                'id' => $this->activeAssignment->id,
                'employee_id' => $this->activeAssignment->employee_id,
                'assigned_at' => $this->activeAssignment->assigned_at,
                'employee' => $this->activeAssignment->relationLoaded('employee') && $this->activeAssignment->employee ? [
                    'id' => $this->activeAssignment->employee->id,
                    'cardnumber' => $this->activeAssignment->employee->cardnumber,
                    'first_name' => $this->activeAssignment->employee->first_name,
                    'last_name' => $this->activeAssignment->employee->last_name,
                ] : null,
            ] : null),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
