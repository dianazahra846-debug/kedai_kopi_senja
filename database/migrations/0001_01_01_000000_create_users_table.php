<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Membuat tabel akun untuk autentikasi dan tabel sesi agar login dapat disimpan di database.
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Kolom role membedakan akses Kasir, Manajer, dan Pelanggan.
        Schema::create('users', function (Blueprint $table) {
            $table->id('id_user');
            $table->string('nama');
            $table->string('username')->nullable()->unique();
            $table->string('no_hp', 20)->nullable()->unique();
            $table->string('password');
            $table->enum('role', ['Kasir', 'Manajer', 'Pelanggan'])->default('Pelanggan');
            $table->boolean('wajib_ganti_password')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Hapus tabel yang dibuat oleh migrasi ini saat rollback.
        Schema::dropIfExists('users');
        Schema::dropIfExists('sessions');
    }
};
