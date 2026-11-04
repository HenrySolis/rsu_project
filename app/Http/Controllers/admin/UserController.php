<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\RsuUserPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index()
    {
        $roles = Role::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.users.index', compact('roles'));
    }

    public function data()
    {
        $users = User::with('roles')->orderBy('id', 'desc')->get()->map(function ($user) {
            $roleName = $user->roles->first()?->name ?? $user->role ?? 'N/A';

            return [
                'id' => $user->id,
                'name' => $user->name,
                'surnames' => $user->surnames,
                'dni' => $user->dni,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $roleName,
                'status' => $user->status,
                'updated_at' => $user->updated_at,
                'profile_photo_url' => $user->profile_photo_path ? asset('storage/'.$user->profile_photo_path) : $user->profile_photo_url,
            ];
        });

        return response()->json(['data' => $users]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'surnames' => 'required',
            'dni' => 'required|unique:users,dni',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'role' => 'required|exists:roles,name',
            'status' => 'required|in:0,1',
            'photo' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('profile-photos', 'public');
        }

        $user = User::create([
            'name' => $request->name,
            'surnames' => $request->surnames,
            'dni' => $request->dni,
            'birth_date' => $request->birth_date,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'password' => $request->password,
            'role' => $request->role,
            'status' => (bool) $request->status,
            'profile_photo_path' => $photoPath,
            'email_verified_at' => now(),
        ]);

        $user->syncRoles([$request->role]);
        RsuUserPermissions::syncFromRole($user, $request->role);

        return response()->json(['message' => 'Usuario registrado exitosamente.']);
    }

    public function edit($id)
    {
        $user = User::with('roles')->findOrFail($id);

        return response()->json([
            'user' => [
                'name' => $user->name,
                'surnames' => $user->surnames ?? '',
                'dni' => $user->dni ?? '',
                'birth_date' => $user->birth_date?->format('Y-m-d'),
                'email' => $user->email,
                'phone' => $user->phone ?? '',
                'address' => $user->address ?? '',
                'status' => $user->status,
            ],
            'role' => $user->roles->first()?->name ?? $user->role,
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->merge([
            'name' => $request->filled('name') ? $request->name : $user->name,
            'surnames' => $request->filled('surnames') ? $request->surnames : $user->surnames,
            'dni' => $request->filled('dni') ? $request->dni : $user->dni,
            'email' => $request->filled('email') ? $request->email : $user->email,
            'phone' => $request->filled('phone') ? $request->phone : $user->phone,
            'address' => $request->filled('address') ? $request->address : $user->address,
            'birth_date' => $request->filled('birth_date') ? $request->birth_date : $user->birth_date?->format('Y-m-d'),
        ]);

        $request->validate([
            'name' => 'required|string|max:255',
            'surnames' => 'nullable|string|max:255',
            'dni' => 'nullable|string|max:15|unique:users,dni,'.$id,
            'email' => 'required|email|unique:users,email,'.$id,
            'role' => 'required|exists:roles,name',
            'status' => 'required|in:0,1',
            'photo' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data = [
            'name' => $request->name,
            'surnames' => $request->surnames,
            'dni' => $request->dni,
            'birth_date' => $request->birth_date ?: null,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'role' => $request->role,
            'status' => (bool) $request->status,
        ];

        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }

        if ($request->hasFile('photo')) {
            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }
            $data['profile_photo_path'] = $request->file('photo')->store('profile-photos', 'public');
        }

        $user->load('roles');
        $previousRole = $user->roles->first()?->name ?? $user->role;

        $user->update($data);
        $user->syncRoles([$request->role]);

        if ($previousRole !== $request->role) {
            RsuUserPermissions::syncFromRole($user, $request->role);
        }

        return response()->json(['message' => 'Usuario actualizado exitosamente.']);
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if (auth()->id() === $user->id) {
            return response()->json(['message' => 'No puede eliminar su propio usuario.'], 422);
        }

        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $user->delete();

        return response()->json(['message' => 'Usuario eliminado.']);
    }
}
