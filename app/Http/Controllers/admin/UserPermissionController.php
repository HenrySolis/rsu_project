<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\RsuAuthorization;
use Illuminate\Http\Request;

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
        ]);
    }

    public function update(Request $request, int $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'permissions' => 'nullable|array',
            'permissions.*' => 'string',
        ]);

        $valid = collect(config('rsu_permissions.modules', []))
            ->flatMap(fn ($module) => collect($module['groups'])->flatMap(fn ($g) => collect($g['permissions'])->pluck('name')))
            ->all();

        $selected = collect($request->input('permissions', []))
            ->filter(fn ($name) => in_array($name, $valid, true))
            ->values()
            ->all();

        $user->syncPermissions($selected);
        RsuAuthorization::forgetUserCache($user);

        return response()->json([
            'message' => 'Permisos actualizados correctamente.',
            'permissions' => RsuAuthorization::directPermissionNames($user->fresh()),
            'user_id' => $user->id,
        ]);
    }
}
