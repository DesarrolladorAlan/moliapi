<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                // Si es una petición API o espera JSON, retornar error JSON
                if ($request->expectsJson() || $request->is('api/*') || $request->wantsJson()) {
                    return response()->json([
                        'message' => 'Ya estás autenticado. Cierra sesión primero.',
                        'error' => 'already_authenticated'
                    ], 403);
                }
                
                // Para peticiones web normales, redirigir al home
                return redirect('/');
            }
        }

        return $next($request);
    }
}
