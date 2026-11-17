<?php

namespace App\Support;

class RsuRoutePermission
{
    /** @var array<string, string> */
    protected static array $resourceAliases = [
        'change-reasons' => 'reasons',
        'schedule-changes' => 'scheduling-changes',
        'staff-groups' => 'employeegroups',
        'schedules' => 'scheduling',
    ];

    /** @var array<string, string> */
    protected static array $actionMap = [
        'index' => 'view',
        'show' => 'view',
        'data' => 'view',
        'create' => 'create',
        'store' => 'create',
        'edit' => 'edit',
        'update' => 'edit',
        'destroy' => 'delete',
    ];

    public static function forRoute(?string $routeName): ?string
    {
        if (! $routeName) {
            return null;
        }

        $overrides = config('rsu_route_permissions.overrides', []);
        if (array_key_exists($routeName, $overrides)) {
            return $overrides[$routeName];
        }

        if ($routeName === 'admin.index') {
            return 'dashboard.view';
        }

        if (! str_starts_with($routeName, 'admin.')) {
            return null;
        }

        $segments = explode('.', $routeName);
        if (count($segments) < 3) {
            return null;
        }

        $action = array_pop($segments);
        array_shift($segments); // admin

        if ($segments === ['users', 'permissions']) {
            return 'users.manage';
        }

        if (count($segments) === 1) {
            $resource = $segments[0];
            $prefix = self::$resourceAliases[$resource] ?? $resource;

            if ($resource === 'schedules' && $action === 'dashboard') {
                return 'scheduling.view';
            }

            $suffix = self::$actionMap[$action] ?? null;
            if ($suffix) {
                return "{$prefix}.{$suffix}";
            }
        }

        return null;
    }
}
