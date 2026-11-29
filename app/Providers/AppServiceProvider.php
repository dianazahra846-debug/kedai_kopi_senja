<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Tempat mendaftarkan service khusus aplikasi kalau nanti dibutuhkan.
     */
    public function register(): void
    {
        // Sementara ini belum ada service khusus yang perlu didaftarkan.
        // Laravel masih pakai mekanisme bawaan untuk dependency-nya.
        //
    }

    /**
     * Tempat menjalankan pengaturan awal saat aplikasi dinyalakan.
     */
    public function boot(): void
    {
        // Sementara ini belum ada pengaturan bootstrap tambahan.
        //
    }
}
