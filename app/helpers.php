<?php

use App\Models\User;

if (! function_exists('rsu_can')) {
    function rsu_can(string $permission): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can($permission);
    }
}

if (! function_exists('rsu_permission_names')) {
    /**
     * @return list<string>
     */
    function rsu_permission_names(): array
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return [];
        }

        return $user->getAllPermissions()->pluck('name')->values()->all();
    }
}
