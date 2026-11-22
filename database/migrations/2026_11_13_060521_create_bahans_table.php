
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Membuat penyimpanan bahan, jumlah stok, batas minimum, dan harga bahan.
return new class extends Migration
{
    public function up(): void
    {
        // Stok memakai satuan dasar g, ml, atau pcs agar perhitungan resep seragam.
        Schema::create('bahans', function (Blueprint $table) {
            $table->id('id_bahan');
            $table->string('nama_bahan')->unique();
            $table->enum('satuan_dasar', ['g', 'ml', 'pcs']);
            $table->decimal('stok', 12, 2)->default(0);
            $table->decimal('batas_minimum', 12, 2)->default(0);
            $table->decimal('harga_per_satuan', 12, 2)->default(0);
            $table->dateTime('harga_diperbarui_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bahans');
    }
};
