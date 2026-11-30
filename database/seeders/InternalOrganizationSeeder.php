<?php

namespace Database\Seeders;

use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InternalOrganizationSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $organization = DB::table('organizations')
            ->where('code', 'ANTACHECK-INTERNAL')
            ->first();

        $attributes = [
            'name' => 'AntaCheck',
            'legal_name' => 'AntaCheck',
            'slug' => 'antacheck-interne',
            'type' => OrganizationType::INTERNAL->value,
            'status' => OrganizationStatus::ACTIVE->value,
            'country' => 'MG',
            'timezone' => 'Indian/Antananarivo',
            'currency' => 'MGA',
            'updated_at' => $now,
        ];

        if ($organization === null) {
            DB::table('organizations')->insert([
                ...$attributes,
                'code' => 'ANTACHECK-INTERNAL',
                'created_at' => $now,
            ]);

            return;
        }

        DB::table('organizations')->where('id', $organization->id)->update($attributes);
    }
}
