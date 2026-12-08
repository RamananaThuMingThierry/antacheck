<?php

namespace Database\Seeders;

use App\Enums\OrganizationType;
use App\Models\Organization;
use App\Models\WorkSchedule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WorkScheduleSeeder extends Seeder
{
    public function run(): void
    {
        Organization::query()
            ->where('type', OrganizationType::CUSTOMER->value)
            ->each(function (Organization $organization): void {
                DB::transaction(function () use ($organization): void {
                    $schedule = WorkSchedule::withTrashed()->firstOrNew([
                        'organization_id' => $organization->id,
                        'code' => 'STANDARD',
                    ]);
                    $isNew = ! $schedule->exists;

                    if ($isNew) {
                        $policy = $organization->attendancePolicies()
                            ->where('is_active', true)
                            ->where('code', 'STANDARD')
                            ->first()
                            ?? $organization->attendancePolicies()
                                ->where('is_active', true)
                                ->where('is_default', true)
                                ->first();

                        $schedule->fill([
                            'attendance_policy_id' => $policy?->id,
                            'name' => 'Horaire standard (40 h)',
                            'description' => 'Horaire fixe standard de 40 heures par semaine.',
                            'type' => 'FIXED',
                            'timezone' => $organization->timezone ?: 'Indian/Antananarivo',
                            'weekly_work_minutes' => 2400,
                            'is_active' => true,
                        ]);
                    }

                    $hasOtherActiveDefault = $organization->workSchedules()
                        ->where('is_active', true)
                        ->where('is_default', true)
                        ->when($schedule->exists, fn ($query) => $query->whereKeyNot($schedule->getKey()))
                        ->exists();

                    if (! $hasOtherActiveDefault) {
                        $schedule->is_default = true;
                    }

                    if ($schedule->trashed()) {
                        $schedule->deleted_at = null;
                    }

                    $schedule->save();
                });
            });
    }
}
