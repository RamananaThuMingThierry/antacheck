<?php

namespace Database\Seeders;

use App\Enums\OrganizationType;
use App\Enums\SiteStatus;
use App\Enums\SiteType;
use App\Models\Organization;
use App\Models\Site;
use Illuminate\Database\Seeder;

class SiteSeeder extends Seeder
{
    public function run(): void
    {
        Organization::query()
            ->where('type', OrganizationType::CUSTOMER->value)
            ->each(function (Organization $organization): void {
                $site = Site::withTrashed()->firstOrNew([
                    'organization_id' => $organization->id,
                    'code' => 'MAIN',
                ]);
                $isNew = ! $site->exists;

                if ($isNew) {
                    $hasMainSite = $organization->sites()
                        ->where('is_main', true)
                        ->where('status', SiteStatus::ACTIVE->value)
                        ->exists();

                    $site->fill([
                        'name' => 'Site principal',
                        'type' => SiteType::HEADQUARTERS,
                        'country' => $organization->country ?: 'MG',
                        'timezone' => $organization->timezone ?: 'Indian/Antananarivo',
                        'is_main' => ! $hasMainSite,
                        'status' => SiteStatus::ACTIVE,
                    ]);
                }

                if ($site->trashed()) {
                    $site->deleted_at = null;
                }

                $site->save();
            });
    }
}
