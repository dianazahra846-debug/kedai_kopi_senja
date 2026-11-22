<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Menyimpan pilihan ukuran dan potongan harga untuk masing-masing item pesanan.
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Ukuran boleh kosong untuk kategori yang tidak memiliki pilihan ukuran.
        Schema::table('detail_pesanans', function (Blueprint $table) {
            $table->string('ukuran')->nullable()->after('jumlah');
            $table->decimal('diskon_item', 12, 2)->default(0)->after('subtotal_item');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('detail_pesanans', function (Blueprint $table) {
            $table->dropColumn(['ukuran', 'diskon_item']);
        });
    }
};
