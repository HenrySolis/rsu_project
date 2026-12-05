<?php

namespace App\Support;

use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RsuUserPermissions
{
    public static function syncFromRole(User $user, string $roleName): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $normalized = trim($roleName);
        $role = Role::query()
            ->where('guard_name', 'web')
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($normalized)])
            ->first();

        if (! $role) {
            $role = Role::query()->firstOrCreate([
                'name' => $normalized,
                'guard_name' => 'web',
            ]);
        }

        $rolePermissions = $role->permissions()->get();
        $user->syncPermissions($rolePermissions);
        RsuAuthorization::forgetUserCache($user);
    }
}
