<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\RsuUserPermissions;
use Illuminate\Database\Seeder;

class SyncUserRolesSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->each(function (User $user) {
            $role = $user->role ?: ($user->roles->first()?->name ?? 'ADMINISTRADOR');
            $user->syncRoles([$role]);
            RsuUserPermissions::syncFromRole($user, $role);
        });
    }
}
