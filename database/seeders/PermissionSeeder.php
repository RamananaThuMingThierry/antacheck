<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /** @var list<string> */
    private const RESOURCES = [
        'organizations',
        'users',
        'roles',
        'modules',
        'services',
        'plans',
        'subscriptions',
        'payment_methods',
        'invoices',
        'payments',
        'platform_settings',
        'audit_logs',
        'notifications',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::RESOURCES as $resource) {
            foreach (['view', 'create', 'update', 'delete'] as $action) {
                Permission::findOrCreate("{$resource}.{$action}", 'web');
            }
        }
    }
}
