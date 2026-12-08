<?php

namespace App\Models;

use App\Enums\EmployeeStatus;
use App\Enums\Gender;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Employee extends Model
{
    use SoftDeletes;

    protected $appends = ['photo_url'];

    protected $fillable = [
        'organization_id', 'site_id', 'department_id', 'position_id', 'user_id', 'manager_id',
        'cardnumber', 'first_name', 'last_name', 'gender', 'birth_date', 'birth_place',
        'nationality', 'cin', 'cin_issued_at', 'cin_issued_place', 'photo', 'email',
        'personal_email', 'phone', 'secondary_phone', 'address', 'city', 'region', 'country',
        'hired_at', 'terminated_at', 'termination_reason', 'status', 'notes', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'status' => EmployeeStatus::class,
            'birth_date' => 'date',
            'cin_issued_at' => 'date',
            'hired_at' => 'date',
            'terminated_at' => 'date',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(self::class, 'manager_id');
    }

    public function workScheduleAssignments(): HasMany
    {
        return $this->hasMany(EmployeeWorkSchedule::class);
    }

    public function badgeAssignments(): HasMany
    {
        return $this->hasMany(EmployeeBadge::class);
    }

    public function attendanceSessions(): HasMany
    {
        return $this->hasMany(AttendanceSession::class);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo ? Storage::disk('public')->url($this->photo) : null;
    }
}
