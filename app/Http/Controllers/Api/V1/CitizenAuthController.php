<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class CitizenAuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'dni' => ['required', 'string', 'digits:8', Rule::unique('users', 'dni')],
            'name' => ['required', 'string', 'max:255'],
            'surnames' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8'],
            'zone_id' => ['required', 'integer', 'exists:zones,id'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        abort_unless(
            Zone::whereKey($validated['zone_id'])->where('status', 'Activo')->exists(),
            422,
            'Selecciona una zona municipal activa.'
        );

        $user = User::create([
            'dni' => $validated['dni'],
            'name' => $validated['name'],
            'surnames' => $validated['surnames'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'CIUDADANO',
            'status' => true,
            'zone_id' => $validated['zone_id'],
        ]);

        return response()->json([
            'message' => 'Cuenta ciudadana creada correctamente.',
            'token_type' => 'Bearer',
            'access_token' => $user->createToken($validated['device_name'] ?? 'App ciudadana')->plainTextToken,
            'citizen' => $this->citizenPayload($user->load('zone')),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::with('zone')->where('email', $validated['email'])->first();

        if (
            ! $user
            || ! $user->status
            || mb_strtoupper(trim($user->role ?? '')) !== 'CIUDADANO'
            || ! Hash::check($validated['password'], $user->password)
        ) {
            return response()->json(['message' => 'Las credenciales ciudadanas no son válidas.'], 401);
        }

        return response()->json([
            'message' => 'Bienvenido a RSU Ciudadano.',
            'token_type' => 'Bearer',
            'access_token' => $user->createToken($validated['device_name'] ?? 'App ciudadana')->plainTextToken,
            'citizen' => $this->citizenPayload($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->citizenPayload($request->user()->loadMissing('zone')),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Sesión ciudadana cerrada correctamente.']);
    }

    private function citizenPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'dni' => $user->dni,
            'name' => $user->name,
            'surnames' => $user->surnames,
            'email' => $user->email,
            'zone' => $user->zone ? [
                'id' => $user->zone->id,
                'name' => $user->zone->name,
                'department' => $user->zone->department,
                'province' => $user->zone->province,
                'district' => $user->zone->district,
                'coordinates' => $user->zone->coordinates,
            ] : null,
        ];
    }
}
