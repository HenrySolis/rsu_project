<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\RsuAuthorization;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;

class UserPermissionController extends Controller
{
    public function edit(int $id)
    {
        $user = User::with('roles', 'permissions')->findOrFail($id);

        $assigned = $user->getDirectPermissions()->pluck('name')->all();

        return view('admin.users.permissions', [
            'user' => $user,
            'modules' => config('rsu_permissions.modules', []),
            'assigned' => $assigned,
            'isAdminUser' => RsuAuthorization::isAdminUser($user),
            'criticalAdminPermissions' => RsuAuthorization::CRITICAL_ADMIN_PERMISSIONS,
        ]);
    }

    public function update(Request $request, int $id)
    {
        $user = User::with('roles')->findOrFail($id);

        $request->validate([
            'permissions' => 'nullable|array',
            'permissions.*' => 'string',
        ]);

        $valid = collect(config('rsu_permissions.modules', []))
            ->flatMap(fn ($module) => collect($module['groups'])->flatMap(fn ($g) => collect($g['permissions'])->pluck('name')))
            ->all();

        $selected = collect($request->input('permissions', []))
            ->filter(fn ($name) => in_array($name, $valid, true))
            ->unique()
            ->values()
            ->all();

        if (RsuAuthorization::isAdminUser($user)) {
            $missingCritical = array_values(array_diff(RsuAuthorization::CRITICAL_ADMIN_PERMISSIONS, $selected));
            if ($missingCritical !== []) {
                return response()->json([
                    'message' => 'No se pueden revocar los permisos críticos de gestión de usuarios y roles/permisos para el rol Administrador.',
                    'missing_critical_permissions' => $missingCritical,
                ], 422);
            }
        }

        $permissionModels = collect($selected)->map(fn (string $name) => Permission::query()->firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]))->all();

        $user->syncPermissions($permissionModels);
        RsuAuthorization::forgetUserCache($user);

        return response()->json([
            'message' => 'Permisos actualizados correctamente.',
            'permissions' => RsuAuthorization::directPermissionNames($user->fresh()),
            'user_id' => $user->id,
        ]);
    }
}
