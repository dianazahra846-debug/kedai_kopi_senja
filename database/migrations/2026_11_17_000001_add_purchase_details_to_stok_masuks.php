<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Menambahkan rincian harga, total pengeluaran, dan catatan pada transaksi stok masuk.
return new class extends Migration
{
    public function up(): void
    {
        // Kolom ini melengkapi jumlah bahan dengan informasi biaya pembeliannya.
        Schema::table('stok_masuks', function (Blueprint $table) {
            $table->decimal('harga_satuan_beli', 12, 2)->nullable();
            $table->decimal('total_pengeluaran', 12, 2)->default(0);
            $table->string('catatan', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stok_masuks', function (Blueprint $table) {
            $table->dropColumn(['harga_satuan_beli', 'total_pengeluaran', 'catatan']);
        });
    }
};
