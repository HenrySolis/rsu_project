<?php

namespace App\Support;

use App\Models\User;
use Spatie\Permission\Models\Role;

class RsuUserPermissions
{
    public static function syncFromRole(User $user, string $roleName): void
    {
        $role = Role::findByName($roleName, 'web');
        $user->syncPermissions($role->permissions->pluck('name')->all());
        RsuAuthorization::forgetUserCache($user);
    }
}
