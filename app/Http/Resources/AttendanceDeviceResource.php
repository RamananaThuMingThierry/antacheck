<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceDeviceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'site_id' => $this->site_id,
            'site' => $this->whenLoaded('site', fn () => $this->site ? ['id' => $this->site->id, 'code' => $this->site->code, 'name' => $this->site->name] : null),
            'name' => $this->name,
            'code' => $this->code,
            'device_identifier' => $this->device_identifier,
            'serial_number' => $this->serial_number,
            'type' => $this->type,
            'manufacturer' => $this->manufacturer,
            'model' => $this->model,
            'os_version' => $this->os_version,
            'app_version' => $this->app_version,
            'supports_nfc' => $this->supports_nfc,
            'supports_qr' => $this->supports_qr,
            'offline_enabled' => $this->offline_enabled,
            'status' => $this->status,
            'last_seen_at' => $this->last_seen_at,
            'last_sync_at' => $this->last_sync_at,
            'activated_at' => $this->activated_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
