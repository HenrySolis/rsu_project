<?php

namespace App\Http\Middleware;

use App\Support\RsuAuthorization;
use App\Support\RsuRoutePermission;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRsuPermission
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'No autenticado.'], 401);
            }

            return redirect()->guest(route('login'));
        }

        if ($request->routeIs('admin.session.permissions', 'admin.session.sidebar')) {
            return $next($request);
        }

        $permission = RsuRoutePermission::forRoute($request->route()?->getName());
        if ($permission === null) {
            return $next($request);
        }

        if (RsuAuthorization::userCan($user, $permission)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'No tiene permiso para realizar esta acción.',
            ], 403);
        }

        abort(403, 'No tiene permiso para acceder a esta sección.');
    }
}
