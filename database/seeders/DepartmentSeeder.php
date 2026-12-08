<?php

namespace Database\Seeders;

use App\Enums\DepartmentStatus;
use App\Enums\OrganizationType;
use App\Models\Department;
use App\Models\Organization;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        Organization::query()
            ->where('type', OrganizationType::CUSTOMER->value)
            ->each(function (Organization $organization): void {
                $site = $organization->sites()->where('code', 'MAIN')->first();

                if ($site === null) {
                    return;
                }

                $department = Department::withTrashed()->firstOrNew([
                    'organization_id' => $organization->id,
                    'site_id' => $site->id,
                    'code' => 'GENERAL',
                ]);

                if (! $department->exists) {
                    $department->fill([
                        'name' => 'Administration générale',
                        'description' => 'Département général de démonstration.',
                        'status' => DepartmentStatus::ACTIVE,
                    ]);
                }

                if ($department->trashed()) {
                    $department->deleted_at = null;
                }

                $department->save();
            });
    }
}
