<?php

namespace Database\Seeders;

use App\Enums\EmployeeStatus;
use App\Enums\Gender;
use App\Enums\OrganizationType;
use App\Models\Employee;
use App\Models\Organization;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        Organization::query()
            ->where('type', OrganizationType::CUSTOMER->value)
            ->each(function (Organization $organization): void {
                $position = $organization->positions()
                    ->where('code', 'GENERAL-STAFF')
                    ->first();

                if ($position === null) {
                    return;
                }

                $cardNumber = 'DEMO-'.Str::upper(Str::substr($organization->code, 0, 40)).'-0001';
                $employee = Employee::withTrashed()->firstOrNew([
                    'organization_id' => $organization->id,
                    'cardnumber' => $cardNumber,
                ]);

                if (! $employee->exists) {
                    $employee->fill([
                        'site_id' => $position->site_id,
                        'department_id' => $position->department_id,
                        'position_id' => $position->id,
                        'first_name' => 'Employé',
                        'last_name' => 'Démo',
                        'gender' => Gender::NOT_SPECIFIED,
                        'country' => $organization->country ?: 'MG',
                        'hired_at' => today(),
                        'status' => EmployeeStatus::ACTIVE,
                    ]);
                }

                if ($employee->trashed()) {
                    $employee->deleted_at = null;
                }

                $employee->save();
            });
    }
}
