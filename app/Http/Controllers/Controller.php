<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

abstract class Controller
{
    /**
     * Respuesta para una regla de negocio que impide eliminar un registro:
     * JSON (422) para las peticiones AJAX y redirección con mensaje para las demás.
     */
    protected function failDelete(string $message, string $route, int $status = 422): JsonResponse|RedirectResponse
    {
        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return redirect()->route($route)->with('error', $message);
    }
}
