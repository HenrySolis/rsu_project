<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $permissionModels = collect();
        foreach (config('rsu_permissions.modules', []) as $module) {
            foreach ($module['groups'] as $group) {
                foreach ($group['permissions'] as $permission) {
                    $permissionModels->push(
                        Permission::query()->firstOrCreate([
                            'name' => $permission['name'],
                            'guard_name' => 'web',
                        ])
                    );
                }
            }
        }

        // DatabaseSeeder usa WithoutModelEvents; limpiamos caché en memoria antes de sincronizar roles.
        $registrar->forgetCachedPermissions();

        $admin = Role::query()->firstOrCreate([
            'name' => 'ADMINISTRADOR',
            'guard_name' => 'web',
        ]);
        $admin->syncPermissions($permissionModels->all());

        $staffControl = Role::query()->firstOrCreate([
            'name' => 'CONTROL DE PERSONAL',
            'guard_name' => 'web',
        ]);
        $staffPermissions = $permissionModels->filter(function (Permission $permission) {
            $name = $permission->name;

            return str_ends_with($name, '.view')
                || str_starts_with($name, 'employees.')
                || str_starts_with($name, 'attendances.')
                || str_starts_with($name, 'vacations.')
                || str_starts_with($name, 'scheduling.')
                || $name === 'dashboard.view';
        })->values()->all();
        $staffControl->syncPermissions($staffPermissions);

        $registrar->forgetCachedPermissions();
    }
}
