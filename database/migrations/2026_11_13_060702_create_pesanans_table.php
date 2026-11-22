<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Membuat data utama transaksi: pemesan, meja, pembayaran, status, dan nilai tagihan.
return new class extends Migration
{
    public function up(): void
    {
        // Status menyimpan tahap pesanan dari Baru hingga Selesai atau Dibatalkan.
        Schema::create('pesanans', function (Blueprint $table) {
            $table->id('id_pesanan');
            $table->unsignedBigInteger('id_user');
            $table->unsignedTinyInteger('no_meja');
            $table->enum('metode_bayar', ['Tunai', 'QRIS']);
            $table->enum('status', ['Baru', 'Diproses', 'Selesai', 'Dibatalkan'])->default('Baru');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('service', 12, 2);
            $table->decimal('pajak', 12, 2);
            $table->decimal('total', 12, 2);
            $table->timestamps();

            $table->foreign('id_user')->references('id_user')->on('users')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanans');
    }
};
