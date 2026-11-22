<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Membuat hubungan takaran bahan yang menyusun setiap menu.
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Foreign key menjaga resep terhubung ke menu dan bahan yang benar.
        Schema::create('reseps', function (Blueprint $table) {
            $table->id('id_resep');
            $table->unsignedBigInteger('id_menu');
            $table->unsignedBigInteger('id_bahan');
            $table->decimal('takaran', 10, 2);
            $table->timestamps();

            // Relasi Foreign key (composition dengan menu)
            $table->foreign('id_menu')->references('id_menu')->on('menus')->onDelete('cascade');
            $table->foreign('id_bahan')->references('id_bahan')->on('bahans')->onDelete('restrict');

            // Mencegah satu bahan dimasukkan dua kali pada menu yang sama
            $table->unique(['id_menu', 'id_bahan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reseps');
    }
};
