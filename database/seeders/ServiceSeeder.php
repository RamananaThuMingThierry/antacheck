<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ModuleSeeder::class);

        $moduleIds = DB::table('modules')->pluck('id', 'code');
        $now = now();
        $definitions = [
            ['attendance', 'attendance_check_in', 'Pointage des employés', 'Enregistrement des heures d’entrée, de pause et de sortie.', 'clock-arrow-up', true, true, true, ['NFC', 'QR_CODE'], false],
            ['employees', 'employee_directory', 'Annuaire des employés', 'Consultation et gestion des fiches des employés.', 'contact-round', true, true, false, [], false],
            ['scheduling', 'work_schedules', 'Plannings de travail', 'Création et consultation des horaires de travail.', 'calendar-days', true, true, false, [], true],
            ['leave_management', 'leave_requests', 'Demandes de congé', 'Soumission et suivi des demandes de congé et d’absence.', 'calendar-off', true, true, false, [], true],
            ['reports', 'attendance_reports', 'Rapports de pointage', 'Consultation et export des rapports de présence.', 'chart-no-axes-combined', true, false, false, [], false],
            ['organization_structure', 'organization_sites', 'Sites et départements', 'Organisation des sites, départements et postes.', 'network', true, true, false, [], false],
            ['cooperatives', 'cooperative_directory', 'Annuaire des coopératives', 'Gestion des coopératives, guichets et contacts.', 'building-2', true, true, false, [], false],
            ['counter_attendance', 'counter_check_in', 'Pointage des guichets', 'Enregistrement des ouvertures et fermetures des guichets.', 'store', true, true, true, ['NFC', 'QR_CODE'], false],
            ['manifolds', 'manifold_tracking', 'Suivi des manifolds', 'Suivi des récupérations et restitutions de manifolds.', 'qr-code', true, true, true, ['QR_CODE'], true],
            ['equipment', 'equipment_inventory', 'Inventaire du matériel', 'Suivi du matériel, des attributions et des restitutions.', 'package', true, true, false, [], true],
            ['badges', 'badge_management', 'Gestion des badges', 'Attribution et gestion des badges NFC et QR Code.', 'id-card', true, true, true, ['NFC', 'QR_CODE'], true],
            ['devices', 'device_registry', 'Gestion des terminaux', 'Enregistrement et supervision des terminaux.', 'tablet-smartphone', true, true, true, [], false],
            ['missions', 'mission_orders', 'Ordres de mission', 'Création et suivi des missions et déplacements professionnels.', 'briefcase-business', true, true, false, [], true],
            ['approvals', 'approval_workflows', 'Circuits de validation', 'Traitement des demandes selon les circuits de validation.', 'clipboard-check', true, true, false, [], true],
            ['user_management', 'organization_users', 'Utilisateurs de l’entreprise', 'Gestion des comptes, rôles et accès des utilisateurs.', 'shield-check', true, true, false, [], false],
        ];

        $rows = [];

        foreach ($definitions as [$moduleCode, $code, $name, $description, $icon, $web, $mobile, $device, $methods, $approval]) {
            if (! isset($moduleIds[$moduleCode])) {
                continue;
            }

            $rows[] = [
                'module_id' => $moduleIds[$moduleCode],
                'code' => $code,
                'name' => $name,
                'description' => $description,
                'icon' => $icon,
                'supports_web' => $web,
                'supports_mobile' => $mobile,
                'requires_device' => $device,
                'identification_methods' => json_encode($methods, JSON_THROW_ON_ERROR),
                'requires_approval' => $approval,
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ];
        }

        DB::table('services')->upsert(
            $rows,
            ['code'],
            ['module_id', 'name', 'description', 'icon', 'supports_web', 'supports_mobile', 'requires_device', 'identification_methods', 'requires_approval', 'is_active', 'sort_order', 'updated_at', 'deleted_at'],
        );
    }
}
