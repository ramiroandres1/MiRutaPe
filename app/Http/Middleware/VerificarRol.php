<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Deja pasar solo a los roles indicados; a los demás los manda a su propia pantalla de inicio. */
class VerificarRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user || ! in_array($user->rol, $roles, true)) {
            return $user ? redirect($user->inicioSegunRol()) : redirect()->route('login');
        }

        return $next($request);
    }
}
