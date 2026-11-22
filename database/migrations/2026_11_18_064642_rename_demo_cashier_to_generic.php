<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Mengganti nama akun kasir demo menjadi nama peran umum dan menyediakan rollback-nya.
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Batasi pembaruan ke akun yang cocok agar nama pengguna lain tidak ikut berubah.
        DB::table('users')
            ->where('username', 'kasir')
            ->where('nama', 'Sari (Kasir)')
            ->update(['nama' => 'Kasir']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('users')
            ->where('username', 'kasir')
            ->where('nama', 'Kasir')
            ->update(['nama' => 'Sari (Kasir)']);
    }
};
