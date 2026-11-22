<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Belum ada binding service khusus; dependency saat ini memakai mekanisme default Laravel.
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Belum ada proses bootstrap tambahan untuk aplikasi.
        //
    }
}
