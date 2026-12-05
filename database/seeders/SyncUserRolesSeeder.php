<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\RsuUserPermissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SyncUserRolesSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        if (! Role::query()->where('guard_name', 'web')->where('name', 'ADMINISTRADOR')->exists()) {
            $this->call(RolesAndPermissionsSeeder::class);
            $registrar->forgetCachedPermissions();
        }

        User::query()->each(function (User $user) {
            if (mb_strtoupper(trim((string) $user->role)) === 'CIUDADANO') {
                return;
            }

            $rawRole = trim((string) ($user->role ?: ($user->roles->first()?->name ?? 'ADMINISTRADOR')));
            $matchedRole = Role::query()
                ->where('guard_name', 'web')
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($rawRole)])
                ->first();

            $roleName = $matchedRole?->name ?? $rawRole;
            if (! $matchedRole) {
                $matchedRole = Role::query()->firstOrCreate([
                    'name' => $roleName,
                    'guard_name' => 'web',
                ]);
            }

            if (empty($user->role)) {
                $user->forceFill(['role' => $roleName])->saveQuietly();
            }

            $user->syncRoles([$matchedRole]);
            RsuUserPermissions::syncFromRole($user, $roleName);
        });

        $registrar->forgetCachedPermissions();
    }
}
