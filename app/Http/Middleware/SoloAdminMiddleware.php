<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Acciones reservadas al administrador (borrar, catálogo de precios...).
 * El grupo 'admin' también deja pasar a taller; este middleware no.
 */
class SoloAdminMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Solo un administrador puede hacer esto.');

        return $next($request);
    }
}
