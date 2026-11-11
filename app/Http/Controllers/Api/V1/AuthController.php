<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $employee = Employee::with('employeeType')
            ->where('email', $validated['email'])
            ->first();

        if (
            ! $employee
            || $employee->status !== 'Activo'
            || mb_strtolower($employee->employeeType?->name ?? '') !== 'conductor'
            || ! Hash::check($validated['password'], $employee->password)
        ) {
            return response()->json(['message' => 'Las credenciales no son válidas para el acceso de conductores.'], 401);
        }

        $token = $employee->createToken($validated['device_name'] ?? 'App móvil municipal')->plainTextToken;

        return response()->json([
            'message' => 'Bienvenido al servicio municipal de recolección.',
            'token_type' => 'Bearer',
            'access_token' => $token,
            'employee' => $this->employeePayload($employee),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $employee = $request->user()->loadMissing('employeeType');

        return response()->json(['data' => $this->employeePayload($employee)]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Sesión móvil cerrada correctamente.']);
    }

    private function employeePayload(Employee $employee): array
    {
        return [
            'id' => $employee->id,
            'names' => $employee->names,
            'last_names' => $employee->last_names,
            'email' => $employee->email,
            'phone' => $employee->phone,
            'license' => $employee->license,
            'photo_url' => $this->photoUrl($employee->photo),
            'employee_type' => $employee->employeeType?->name,
        ];
    }

    private function photoUrl(?string $photo): ?string
    {
        if (
            ! $photo
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $photo)
            || (str_starts_with($photo, '/') && ! str_starts_with($photo, '/storage/'))
        ) {
            return null;
        }

        return str_starts_with($photo, '/storage/')
            ? url($photo)
            : Storage::disk('public')->url($photo);
    }
}
