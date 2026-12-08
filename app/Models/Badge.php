<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Badge extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'card_number',
        'nfc_uid',
        'qr_token_hash',
        'type',
        'status',
        'activated_at',
        'expires_at',
        'blocked_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'activated_at' => 'datetime',
            'expires_at' => 'datetime',
            'blocked_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function employeeAssignments(): HasMany
    {
        return $this->hasMany(EmployeeBadge::class);
    }

    public function activeAssignment(): HasOne
    {
        return $this->hasOne(EmployeeBadge::class)
            ->whereNull('revoked_at')
            ->latestOfMany('assigned_at');
    }
}
