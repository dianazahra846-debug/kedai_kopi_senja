<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Menyediakan tabel cache dan kunci cache saat aplikasi memakai penyimpanan database.
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Cache menyimpan nilai sementara, sedangkan cache_locks mencegah pekerjaan ganda.
        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->bigInteger('expiration')->index();
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->bigInteger('expiration')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Menghapus kedua tabel penyimpanan cache pada rollback.
        Schema::dropIfExists('cache');
        Schema::dropIfExists('cache_locks');
    }
};
