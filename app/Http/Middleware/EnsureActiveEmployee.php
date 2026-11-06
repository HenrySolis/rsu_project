<?php

namespace App\Http\Middleware;

use App\Models\Employee;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveEmployee
{
    public function handle(Request $request, Closure $next): Response
    {
        $employee = $request->user();

        if (
            ! $employee instanceof Employee
            || $employee->status !== 'Activo'
            || mb_strtolower($employee->employeeType?->name ?? '') !== 'conductor'
        ) {
            return response()->json(['message' => 'La cuenta no tiene acceso a los servicios móviles.'], 403);
        }

        return $next($request);
    }
}
