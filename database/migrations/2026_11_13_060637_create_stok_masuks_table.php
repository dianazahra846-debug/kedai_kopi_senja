<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Membuat catatan penambahan stok bahan dan pengguna yang mencatatnya.
return new class extends Migration
{
    public function up(): void
    {
        // Satu transaksi mencatat tanggal dan jumlah bahan yang diterima.
        Schema::create('stok_masuks', function (Blueprint $table) {
            $table->id('id_stok_masuk');
            $table->unsignedBigInteger('id_bahan');
            $table->unsignedBigInteger('id_user');
            $table->date('tanggal');
            $table->decimal('jumlah', 12, 2);
            $table->timestamps();

            $table->foreign('id_bahan')->references('id_bahan')->on('bahans')->onDelete('restrict');
            $table->foreign('id_user')->references('id_user')->on('users')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_masuks');
    }
};
