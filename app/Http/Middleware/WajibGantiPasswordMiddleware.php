<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class WajibGantiPasswordMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->role === 'Pelanggan' && Auth::user()->wajib_ganti_password) {
            if (!$request->routeIs('pelanggan.ganti-password*')) {
                return redirect()->route('pelanggan.ganti-password');
            }
        }

        return $next($request);
    }
}