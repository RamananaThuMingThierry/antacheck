<?php

namespace App\Models;

use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Organization extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'legal_name',
        'slug',
        'logo',
        'nif',
        'stat',
        'rcs',
        'email',
        'phone',
        'secondary_phone',
        'address',
        'city',
        'country',
        'website',
        'timezone',
        'currency',
        'status',
        'created_by',
    ];

    protected $attributes = [
        'type' => OrganizationType::CUSTOMER->value,
        'status' => OrganizationStatus::PENDING->value,
        'country' => 'MG',
        'timezone' => 'Indian/Antananarivo',
        'currency' => 'MGA',
    ];

    protected $appends = ['logo_url'];

    public function isCustomer(): bool
    {
        return $this->type === OrganizationType::CUSTOMER->value;
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? '/storage/'.ltrim($this->logo, '/') : null;
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function positions(): HasMany
    {
        return $this->hasMany(Position::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function attendancePolicies(): HasMany
    {
        return $this->hasMany(AttendancePolicy::class);
    }

    public function workSchedules(): HasMany
    {
        return $this->hasMany(WorkSchedule::class);
    }

    public function employeeWorkSchedules(): HasMany
    {
        return $this->hasMany(EmployeeWorkSchedule::class);
    }

    public function holidayCalendars(): HasMany
    {
        return $this->hasMany(HolidayCalendar::class);
    }

    public function badges(): HasMany
    {
        return $this->hasMany(Badge::class);
    }

    public function employeeBadges(): HasMany
    {
        return $this->hasMany(EmployeeBadge::class);
    }

    public function attendanceDevices(): HasMany
    {
        return $this->hasMany(AttendanceDevice::class);
    }

    public function organizationServices(): HasMany
    {
        return $this->hasMany(OrganizationService::class);
    }

    public function attendanceSessions(): HasMany
    {
        return $this->hasMany(AttendanceSession::class);
    }
}
