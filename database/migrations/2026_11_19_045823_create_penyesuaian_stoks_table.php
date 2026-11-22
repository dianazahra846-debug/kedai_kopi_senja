<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Membuat riwayat audit untuk penyesuaian stok manual beserta alasan dan pencatatnya.
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Foreign key restrict menjaga catatan tetap terhubung ke bahan dan pengguna yang ada.
        Schema::create('penyesuaian_stoks', function (Blueprint $table) {
            $table->id('id_penyesuaian');
            $table->unsignedBigInteger('id_bahan');
            $table->unsignedBigInteger('id_user');
            $table->string('jenis', 20);
            $table->decimal('perubahan', 12, 2);
            $table->string('alasan', 500);
            $table->timestamps();

            $table->foreign('id_bahan')->references('id_bahan')->on('bahans')->restrictOnDelete();
            $table->foreign('id_user')->references('id_user')->on('users')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penyesuaian_stoks');
    }
};
