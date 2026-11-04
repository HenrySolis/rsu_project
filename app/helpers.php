<?php

use App\Models\User;
use App\Support\RsuAuthorization;

if (! function_exists('rsu_can')) {
    function rsu_can(string $permission): bool
    {
        $user = auth()->user();

        return $user instanceof User && RsuAuthorization::userCan($user, $permission);
    }
}

if (! function_exists('rsu_permission_names')) {
    /**
     * Permisos directos del usuario (model_has_permissions).
     *
     * @return list<string>
     */
    function rsu_permission_names(): array
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return [];
        }

        return RsuAuthorization::directPermissionNames($user);
    }
}

if (! function_exists('rsu_prune_empty_menu_headers')) {
    /**
     * Oculta encabezados de sección del sidebar si no hay enlaces visibles debajo.
     *
     * @param  array<int, mixed>  $items
     * @return array<int, mixed>
     */
    function rsu_prune_empty_menu_headers(array $items): array
    {
        $out = [];
        $pendingHeader = null;

        foreach ($items as $item) {
            if (\JeroenNoten\LaravelAdminLte\Helpers\MenuItemHelper::isHeader($item)) {
                $pendingHeader = $item;

                continue;
            }

            $allowed = is_array($item) ? empty($item['restricted']) : true;
            $visible = $allowed && (
                \JeroenNoten\LaravelAdminLte\Helpers\MenuItemHelper::isLink($item)
                || (\JeroenNoten\LaravelAdminLte\Helpers\MenuItemHelper::isSubmenu($item) && count($item['submenu'] ?? []) > 0)
                || (is_array($item) && isset($item['type']))
            );

            if (! $visible) {
                continue;
            }

            if ($pendingHeader !== null) {
                $out[] = $pendingHeader;
                $pendingHeader = null;
            }

            $out[] = $item;
        }

        return $out;
    }
}
