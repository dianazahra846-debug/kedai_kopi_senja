<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Menetapkan batas minimum standar 50 sekaligus memperbarui bahan lama yang nilainya nol.
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Ubah default untuk data baru dan isi nilai 50 pada baris lama yang belum disetel.
        Schema::table('bahans', function (Blueprint $table): void {
            $table->decimal('batas_minimum', 12, 2)->default(50)->change();
        });

        DB::table('bahans')
            ->where('batas_minimum', 0)
            ->update(['batas_minimum' => 50]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bahans', function (Blueprint $table): void {
            $table->decimal('batas_minimum', 12, 2)->default(0)->change();
        });
    }
};
