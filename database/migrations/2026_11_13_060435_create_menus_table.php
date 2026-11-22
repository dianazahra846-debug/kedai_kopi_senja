<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Membuat katalog menu dengan harga jual dan status apakah menu dapat dipesan.
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Setiap menu memiliki kategori teks, harga, serta penanda aktif.
        Schema::create('menus', function (Blueprint $table) {
            $table->id('id_menu');
            $table->string('nama_menu');
            $table->string('kategori');
            $table->decimal('harga_jual', 12, 2);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
