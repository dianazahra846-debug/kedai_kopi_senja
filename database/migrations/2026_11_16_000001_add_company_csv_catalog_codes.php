<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Menambahkan kode katalog untuk impor CSV dan hubungan menu dengan master kategori.
return new class extends Migration
{
    public function up(): void
    {
        // Kode bersifat unik; kategori memakai kode sebagai kunci relasi dari menu.
        Schema::create('kategori_menus', function (Blueprint $table) {
            $table->string('kode_kategori', 20)->primary();
            $table->string('nama_kategori', 50)->unique();
            $table->timestamps();
        });

        Schema::table('bahans', function (Blueprint $table) {
            $table->string('kode_bahan', 20)->nullable()->unique()->after('id_bahan');
        });

        Schema::table('menus', function (Blueprint $table) {
            $table->string('kode_menu', 20)->nullable()->unique()->after('id_menu');
            $table->string('kode_kategori', 20)->nullable()->after('kategori');
            $table->foreign('kode_kategori')
                ->references('kode_kategori')
                ->on('kategori_menus')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->dropForeign(['kode_kategori']);
            $table->dropUnique(['kode_menu']);
            $table->dropColumn(['kode_menu', 'kode_kategori']);
        });

        Schema::table('bahans', function (Blueprint $table) {
            $table->dropUnique(['kode_bahan']);
            $table->dropColumn('kode_bahan');
        });

        Schema::dropIfExists('kategori_menus');
    }
};
