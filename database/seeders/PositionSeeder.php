<?php

namespace Database\Seeders;

use App\Enums\OrganizationType;
use App\Enums\PositionLevel;
use App\Enums\PositionStatus;
use App\Models\Organization;
use App\Models\Position;
use Illuminate\Database\Seeder;

class PositionSeeder extends Seeder
{
    public function run(): void
    {
        Organization::query()
            ->where('type', OrganizationType::CUSTOMER->value)
            ->each(function (Organization $organization): void {
                $department = $organization->departments()
                    ->where('code', 'GENERAL')
                    ->first();

                if ($department === null) {
                    return;
                }

                $position = Position::withTrashed()->firstOrNew([
                    'organization_id' => $organization->id,
                    'site_id' => $department->site_id,
                    'department_id' => $department->id,
                    'code' => 'GENERAL-STAFF',
                ]);

                if (! $position->exists) {
                    $position->fill([
                        'name' => 'Employé polyvalent',
                        'description' => 'Poste de démonstration.',
                        'level' => PositionLevel::OPERATIONAL,
                        'is_managerial' => false,
                        'status' => PositionStatus::ACTIVE,
                    ]);
                }

                if ($position->trashed()) {
                    $position->deleted_at = null;
                }

                $position->save();
            });
    }
}
