<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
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
