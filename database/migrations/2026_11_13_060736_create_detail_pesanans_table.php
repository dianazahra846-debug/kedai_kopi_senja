<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Membuat rincian menu dan harga per item yang membentuk suatu pesanan.
return new class extends Migration
{
    public function up(): void
    {
        // Harga disimpan pada detail supaya perubahan harga menu tidak mengubah transaksi lama.
        Schema::create('detail_pesanans', function (Blueprint $table) {
            $table->id('id_detail');
            $table->unsignedBigInteger('id_pesanan');
            $table->unsignedBigInteger('id_menu');
            $table->integer('jumlah');
            $table->decimal('harga_satuan', 12, 2);
            $table->decimal('subtotal_item', 12, 2);
            $table->timestamps();

            // Composition: jika pesanan dihapus, detail ikut terhapus
            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanans')->onDelete('cascade');
            $table->foreign('id_menu')->references('id_menu')->on('menus')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pesanans');
    }
};
