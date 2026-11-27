<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!session()->has('user_id')) {
            return redirect()->route('login')->with('error', 'Debes iniciar sesión.');
        }

        if ((int) session('user_admin') !== 1) {
            return redirect()->route('servicios.index')
                ->with('error', 'No tienes permisos de administrador.');
        }

        return $next($request);
    }
}