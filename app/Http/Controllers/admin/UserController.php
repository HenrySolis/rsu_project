<?php
namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    public function index()
    {
        // Definimos los tipos de usuario fijos del sistema
        $roles = [
            (object)['name' => 'ADMINISTRADOR'],
            (object)['name' => 'CONTROL DE PERSONAL']
        ];
        return view('admin.users.index', compact('roles'));
    }

    public function data()
    {
        $users = User::orderBy('id', 'desc')->get()->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'surnames' => $user->surnames,
                'dni' => $user->dni,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role ?? 'N/A',
                'status' => $user->status,
                'updated_at' => $user->updated_at,
                'profile_photo_url' => $user->profile_photo_path ? asset('storage/' . $user->profile_photo_path) : $user->profile_photo_url,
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
            'password' => 'required|min:8',
            'role' => 'required',
            'status' => 'required',
            'photo' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048'
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('profile-photos', 'public');
        }

        User::create([
            'name' => $request->name,
            'surnames' => $request->surnames,
            'dni' => $request->dni,
            'birth_date' => $request->birth_date,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'password' => Hash::make($request->password),
            'role' => $request->role, // Guardado directo
            'status' => $request->status,
            'profile_photo_path' => $photoPath,
        ]);

        return response()->json(['message' => 'Usuario registrado exitosamente.']);
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);
        return response()->json([
            'user' => $user,
            'role' => $user->role
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'required',
            'surnames' => 'required',
            'dni' => 'required|unique:users,dni,' . $id,
            'email' => 'required|email|unique:users,email,' . $id,
            'role' => 'required',
            'status' => 'required',
            'photo' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048'
        ]);

        $data = [
            'name' => $request->name,
            'surnames' => $request->surnames,
            'dni' => $request->dni,
            'birth_date' => $request->birth_date,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'role' => $request->role,
            'status' => $request->status,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        if ($request->hasFile('photo')) {
            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }
            $data['profile_photo_path'] = $request->file('photo')->store('profile-photos', 'public');
        }

        $user->update($data);

        return response()->json(['message' => 'Usuario actualizado exitosamente.']);
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }
        $user->delete();
        return response()->json(['message' => 'Usuario eliminado.']);
    }
}