<?php

namespace Database\Seeders;

use App\Enums\OrganizationType;
use App\Models\EmployeeWorkSchedule;
use App\Models\Organization;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PlanningSeeder extends Seeder
{
    public function run(): void
    {
        Organization::query()
            ->where('type', OrganizationType::CUSTOMER->value)
            ->each(function (Organization $organization): void {
                $employeeCardNumber = 'DEMO-'.Str::upper(Str::substr($organization->code, 0, 40)).'-0001';
                $employee = $organization->employees()->where('cardnumber', $employeeCardNumber)->first();
                $schedule = $organization->workSchedules()
                    ->where('code', 'STANDARD')
                    ->where('is_active', true)
                    ->first();

                if ($employee === null || $schedule === null) {
                    return;
                }

                EmployeeWorkSchedule::query()->firstOrCreate(
                    [
                        'organization_id' => $organization->id,
                        'employee_id' => $employee->id,
                        'work_schedule_id' => $schedule->id,
                        'effective_from' => $employee->hired_at->toDateString(),
                    ],
                    [
                        'effective_until' => null,
                        'rotation_start_date' => null,
                        'reason' => 'Affectation initiale de démonstration.',
                    ],
                );
            });
    }
}
