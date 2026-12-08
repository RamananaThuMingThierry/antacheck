<?php

namespace Database\Seeders;

use App\Enums\OrganizationType;
use App\Models\AttendancePolicy;
use App\Models\Organization;
use Illuminate\Database\Seeder;

class AttendancePolicySeeder extends Seeder
{
    public function run(): void
    {
        Organization::query()
            ->where('type', OrganizationType::CUSTOMER->value)
            ->each(function (Organization $organization): void {
                $hasActiveDefault = $organization->attendancePolicies()
                    ->where('is_active', true)
                    ->where('is_default', true)
                    ->exists();

                AttendancePolicy::withTrashed()->firstOrCreate(
                    [
                        'organization_id' => $organization->id,
                        'code' => 'STANDARD',
                    ],
                    [
                        'name' => 'Règle standard',
                        'description' => 'Règle de pointage standard de l’organisation.',
                        'late_tolerance_minutes' => 0,
                        'early_departure_tolerance_minutes' => 0,
                        'overtime_threshold_minutes' => 0,
                        'allow_early_clock_in' => true,
                        'allow_late_clock_out' => true,
                        'allow_manual_clocking' => false,
                        'allow_multiple_sessions' => false,
                        'break_required' => false,
                        'deduct_break_duration' => true,
                        'overtime_enabled' => false,
                        'overtime_requires_approval' => true,
                        'is_default' => ! $hasActiveDefault,
                        'is_active' => true,
                    ]
                );
            });
    }
}
