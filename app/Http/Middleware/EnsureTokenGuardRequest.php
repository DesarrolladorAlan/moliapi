<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EnsureTokenGuardRequest
{
    public function handle(Request $request, Closure $next)
    {
        // Log para depuración
        Log::info('🔵 Middleware EnsureTokenGuardRequest ejecutándose', [
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'headers' => $request->headers->all()
        ]);

        // Forzar el uso del guard api para TODAS las peticiones API
        if ($request->is('api/*')) {
            config(['auth.defaults.guard' => 'api']);
            auth()->shouldUse('api');
            auth()->guard('api')->setRequest($request);
            
            Log::info('✅ Guard api configurado', [
                'guard' => auth()->getDefaultDriver(),
                'user' => auth()->guard('api')->user() ? 'autenticado' : 'no autenticado'
            ]);
        }

        return $next($request);
    }
}