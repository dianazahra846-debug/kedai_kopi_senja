<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Siapkan akun contoh secara idempoten agar pemanggilan ulang tidak menggandakan akun.
        User::firstOrCreate(
            ['username' => 'manajer'],
            [
                'nama' => 'Rani (Manajer)',
                'password' => Hash::make('password123'),
                'role' => 'Manajer',
            ]
        );

        User::firstOrCreate(
            ['username' => 'kasir'],
            [
                'nama' => 'Kasir',
                'password' => Hash::make('password123'),
                'role' => 'Kasir',
            ]
        );

        User::firstOrCreate(
            ['no_hp' => '081234567890'],
            [
                'nama' => 'Budi (Pelanggan)',
                'password' => Hash::make('password123'),
                'role' => 'Pelanggan',
            ]
        );

        // Isi katalog kategori, bahan, menu, dan resep dari berkas data perusahaan.
        $this->call(CompanyCsvSeeder::class);
    }
}
