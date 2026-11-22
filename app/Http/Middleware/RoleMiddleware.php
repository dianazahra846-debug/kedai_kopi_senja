<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    // Memastikan request berasal dari akun yang masuk dan memiliki peran yang diizinkan rute.
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // Pengunjung tanpa sesi dikirim ke form login.
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        // Peran yang tidak terdaftar ditolak sebelum controller dijalankan.
        if (!in_array(Auth::user()->role, $roles)) {
            abort(403, 'Akses Ditolak. Anda tidak memiliki izin membuka halaman ini.');
        }

        return $next($request);
    }
}
