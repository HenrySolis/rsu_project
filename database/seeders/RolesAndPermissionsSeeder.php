<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissionNames = [];
        foreach (config('rsu_permissions.modules', []) as $module) {
            foreach ($module['groups'] as $group) {
                foreach ($group['permissions'] as $permission) {
                    $permissionNames[] = $permission['name'];
                    Permission::findOrCreate($permission['name'], 'web');
                }
            }
        }

        $admin = Role::findOrCreate('ADMINISTRADOR', 'web');
        $admin->syncPermissions($permissionNames);

        $staffControl = Role::findOrCreate('CONTROL DE PERSONAL', 'web');
        $staffControl->syncPermissions(array_values(array_filter($permissionNames, function ($name) {
            return str_ends_with($name, '.view')
                || str_starts_with($name, 'employees.')
                || str_starts_with($name, 'attendances.')
                || str_starts_with($name, 'vacations.')
                || str_starts_with($name, 'scheduling.')
                || $name === 'dashboard.view';
        })));
    }
}
