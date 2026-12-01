<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ModuleSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $modules = [
            [
                'code' => 'attendance',
                'name' => 'Pointage',
                'description' => 'Suivi des entrées, pauses, sorties et heures de travail des employés.',
                'icon' => 'clock',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'employees',
                'name' => 'Gestion des employés',
                'description' => 'Gestion des employés et de leurs informations professionnelles.',
                'icon' => 'users',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'code' => 'scheduling',
                'name' => 'Planification',
                'description' => 'Organisation des horaires, calendriers et plannings de travail.',
                'icon' => 'calendar-days',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'code' => 'leave_management',
                'name' => 'Congés et absences',
                'description' => 'Gestion des demandes de congé, absences et soldes de congés.',
                'icon' => 'calendar-off',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'code' => 'reports',
                'name' => 'Rapports',
                'description' => 'Consultation et export des rapports d’activité.',
                'icon' => 'chart-no-axes-combined',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 5,
            ],
            [
                'code' => 'organization_structure',
                'name' => 'Structure organisationnelle',
                'description' => 'Gestion des sites, départements et postes professionnels de l’entreprise.',
                'icon' => 'network',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 6,
            ],
            [
                'code' => 'cooperatives',
                'name' => 'Gestion des coopératives',
                'description' => 'Gestion des coopératives, guichets, contacts et destinations.',
                'icon' => 'building-2',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 7,
            ],
            [
                'code' => 'counter_attendance',
                'name' => 'Pointage des guichets',
                'description' => 'Enregistrement des ouvertures et fermetures des guichets à l’aide de badges.',
                'icon' => 'store',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 8,
            ],
            [
                'code' => 'manifolds',
                'name' => 'Gestion des manifolds',
                'description' => 'Gestion et suivi des récupérations de manifolds par identification du guichet et scan du QR Code.',
                'icon' => 'qr-code',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 9,
            ],
            [
                'code' => 'equipment',
                'name' => 'Gestion des matériels',
                'description' => 'Gestion des matériels, récupérations, restitutions, états et maintenances.',
                'icon' => 'package',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 10,
            ],
            [
                'code' => 'badges',
                'name' => 'Gestion des badges',
                'description' => 'Attribution, activation, suspension et remplacement des badges NFC et QR Code.',
                'icon' => 'id-card',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 11,
            ],
            [
                'code' => 'devices',
                'name' => 'Gestion des terminaux',
                'description' => 'Enregistrement, configuration et supervision des terminaux de pointage et de récupération.',
                'icon' => 'tablet-smartphone',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 12,
            ],
            [
                'code' => 'missions',
                'name' => 'Gestion des missions',
                'description' => 'Gestion des ordres de mission, déplacements professionnels et validations.',
                'icon' => 'briefcase-business',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 13,
            ],
            [
                'code' => 'approvals',
                'name' => 'Gestion des validations',
                'description' => 'Configuration des circuits de validation et traitement des demandes d’approbation.',
                'icon' => 'clipboard-check',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 14,
            ],
            [
                'code' => 'user_management',
                'name' => 'Gestion des utilisateurs',
                'description' => 'Gestion des comptes utilisateurs, rôles, permissions et accès à l’entreprise.',
                'icon' => 'shield-check',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 15,
            ],
        ];

        DB::table('modules')->upsert(
            array_map(fn (array $module): array => [
                ...$module,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ], $modules),
            ['code'],
            ['name', 'description', 'icon', 'is_core', 'is_active', 'sort_order', 'updated_at', 'deleted_at'],
        );
    }
}
