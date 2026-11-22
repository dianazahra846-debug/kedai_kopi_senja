<?php

use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\WajibGantiPasswordMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    // Daftarkan route web dan command Artisan serta endpoint pemeriksaan kesehatan aplikasi.
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Tentukan halaman tujuan awal setelah pengguna masuk berdasarkan peran akunnya.
        $middleware->redirectUsersTo(function (Request $request): string {
            $user = $request->user();

            return match ($user?->role) {
                'Manajer' => route('manajer.bahan.index'),
                'Kasir' => route('kasir.pesanan.create'),
                'Pelanggan' => $user->wajib_ganti_password
                    ? route('pelanggan.ganti-password')
                    : route('pelanggan.menu'),
                default => abort(403),
            };
        });

        // Beri nama singkat untuk middleware peran dan kewajiban mengganti kata sandi.
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'wajib.ganti.password' => WajibGantiPasswordMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
