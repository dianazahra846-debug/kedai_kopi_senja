<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Menyimpan snapshot bahan yang dipakai tiap item agar pemulihan stok tidak bergantung resep terbaru.
return new class extends Migration
{
    public function up(): void
    {
        // Nama dan satuan ikut disalin agar riwayat tetap terbaca jika bahan kemudian dihapus.
        Schema::create('detail_pesanan_bahans', function (Blueprint $table) {
            $table->id('id_detail_bahan');
            $table->unsignedBigInteger('id_detail');
            $table->unsignedBigInteger('id_bahan')->nullable();
            $table->string('nama_bahan');
            $table->string('satuan_dasar', 10);
            $table->decimal('jumlah_dipakai', 12, 2);
            $table->timestamps();

            $table->foreign('id_detail')
                ->references('id_detail')
                ->on('detail_pesanans')
                ->cascadeOnDelete();
            $table->foreign('id_bahan')
                ->references('id_bahan')
                ->on('bahans')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pesanan_bahans');
    }
};
