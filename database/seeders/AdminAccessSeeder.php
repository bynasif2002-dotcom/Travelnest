<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AdminAccessSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect([
            'admin.dashboard.view',
            'admin.agencies.manage',
            'admin.users.manage',
            'admin.bookings.manage',
            'admin.inventory.manage',
            'admin.notifications.view',
            'admin.payments.manage',
            'admin.reports.view',
            'admin.cms.manage',
            'admin.settings.manage',
            'admin.audit.view',
        ])->mapWithKeys(function (string $name) {
            return [$name => Permission::findOrCreate($name, 'web')];
        });

        foreach (['Admin', 'Super Admin', 'Service Provider', 'Customer', 'Technician'] as $name) {
            Role::findOrCreate($name, 'web');
        }

        $rolePermissions = [
            'Admin' => $permissions->keys()->all(),
            'Super Admin' => $permissions->keys()->all(),
            'Operations' => [
                'admin.dashboard.view',
                'admin.agencies.manage',
                'admin.bookings.manage',
                'admin.inventory.manage',
                'admin.notifications.view',
            ],
            'Finance' => [
                'admin.dashboard.view',
                'admin.notifications.view',
                'admin.payments.manage',
                'admin.reports.view',
            ],
            'Content Editor' => [
                'admin.dashboard.view',
                'admin.notifications.view',
                'admin.cms.manage',
            ],
        ];

        foreach ($rolePermissions as $roleName => $permissionNames) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions->only($permissionNames)->values());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
