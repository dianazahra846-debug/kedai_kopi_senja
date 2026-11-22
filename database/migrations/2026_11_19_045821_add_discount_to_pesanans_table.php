<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Menyediakan kolom total diskon pada ringkasan transaksi pesanan.
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Nilai awal nol menjaga transaksi tanpa promo tetap memiliki total yang konsisten.
        Schema::table('pesanans', function (Blueprint $table) {
            $table->decimal('diskon', 12, 2)->default(0)->after('subtotal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pesanans', function (Blueprint $table) {
            $table->dropColumn('diskon');
        });
    }
};
