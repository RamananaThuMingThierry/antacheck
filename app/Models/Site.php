<?php

namespace App\Models;

use App\Enums\SiteStatus;
use App\Enums\SiteType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Site extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id', 'code', 'name', 'type', 'description', 'email', 'phone',
        'secondary_phone', 'address', 'city', 'region', 'country', 'latitude',
        'longitude', 'timezone', 'is_main', 'status', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => SiteType::class,
            'status' => SiteStatus::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'is_main' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

}
