<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

class RsuAuthorization
{
    /** @var list<string> */
    public const CRITICAL_ADMIN_PERMISSIONS = [
        'users.view',
        'users.create',
        'users.edit',
        'users.delete',
        'users.manage',
    ];

    /** @var null|array<string, true> */
    protected static ?array $permissionCatalog = null;

    public static function isAdminUser(User $user): bool
    {
        $user->loadMissing('roles');

        if ($user->roles->contains(fn ($role) => mb_strtolower((string) $role->name) === 'administrador')) {
            return true;
        }

        return mb_strtolower((string) ($user->role ?? '')) === 'administrador';
    }

    public static function isRsuPermission(string $permission): bool
    {
        return isset(self::catalog()[$permission]);
    }

    /**
     * Acceso según model_has_permissions (lo que configura la pantalla de permisos).
     */
    public static function userCan(User $user, string $permission): bool
    {
        if (! self::isRsuPermission($permission)) {
            return false;
        }

        return in_array($permission, self::directPermissionNames($user), true);
    }

    /**
     * @return list<string>
     */
    public static function directPermissionNames(User $user): array
    {
        $user->loadMissing('permissions');

        return $user->getDirectPermissions()->pluck('name')->values()->all();
    }

    public static function forgetUserCache(?User $user = null): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        if ($user) {
            $user->unsetRelation('permissions');
            $user->unsetRelation('roles');
            Cache::forget('spatie.permission.cache');
        }
    }

    /**
     * @return array<string, true>
     */
    protected static function catalog(): array
    {
        if (self::$permissionCatalog !== null) {
            return self::$permissionCatalog;
        }

        $names = [];
        foreach (config('rsu_permissions.modules', []) as $module) {
            foreach ($module['groups'] as $group) {
                foreach ($group['permissions'] as $permission) {
                    $names[$permission['name']] = true;
                }
            }
        }

        self::$permissionCatalog = $names;

        return self::$permissionCatalog;
    }
}
