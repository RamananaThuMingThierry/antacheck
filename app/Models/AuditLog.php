<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class AuditLog extends Model
{
    use HasUuids;

    protected $table = 'audit_logs';

    protected $fillable = [
        'uuid',
        'organization_id',
        'user_id',
        'action',
        'entity_type',
        'entity_uuid',
        'old_values',
        'new_values',
        'metadata',
        'ip_address',
        'user_agent',
        'performed_at',
    ];

    protected $appends = [
        'encrypted_id',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'metadata' => 'array',
        'performed_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function actor(): BelongsTo
    {
        return $this->user();
    }

    public function getEncryptedIdAttribute(): ?string
    {
        if ($this->getKey() === null) {
            return null;
        }

        return Crypt::encryptString((string) $this->getKey());
    }
}
