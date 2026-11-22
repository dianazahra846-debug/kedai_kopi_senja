<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    // Model katalog menu; resepnya menentukan bahan dan stok yang dibutuhkan.
    protected $table = 'menus';

    protected $primaryKey = 'id_menu';

    protected $fillable = [
        'kode_menu',
        'nama_menu',
        'kategori',
        'kode_kategori',
        'harga_jual',
        'is_aktif',
    ];

    protected $casts = [
        'is_aktif' => 'boolean',
    ];

    // Mengambil daftar bahan dan takaran untuk meracik menu ini.
    public function reseps()
    {
        return $this->hasMany(Resep::class, 'id_menu', 'id_menu');
    }

    // Mengambil kategori katalog yang cocok dengan kode kategori menu.
    public function kategoriMenu()
    {
        return $this->belongsTo(KategoriMenu::class, 'kode_kategori', 'kode_kategori');
    }

    // Mengambil seluruh item pesanan yang pernah memakai menu ini.
    public function detailPesanans()
    {
        return $this->hasMany(DetailPesanan::class, 'id_menu', 'id_menu');
    }

    // Memastikan menu aktif, memiliki resep, dan stok bahan cukup untuk satu porsi.
    public function cekKetersediaan(): array
    {
        if (! $this->is_aktif) {
            return ['tersedia' => false, 'status_label' => 'Nonaktif'];
        }

        if ($this->reseps->isEmpty()) {
            return ['tersedia' => false, 'status_label' => 'Belum ada resep'];
        }

        foreach ($this->reseps as $resep) {
            if (! $resep->bahan) {
                return ['tersedia' => false, 'status_label' => 'Habis'];
            }

            if ((float) $resep->bahan->stok < (float) $resep->takaran) {
                return ['tersedia' => false, 'status_label' => 'Habis'];
            }

            if ((float) $resep->bahan->stok < (float) $resep->bahan->batas_minimum) {
                return ['tersedia' => false, 'status_label' => 'Menipis'];
            }
        }

        return ['tersedia' => true, 'status_label' => 'Tersedia'];
    }

    // Menjumlahkan biaya bahan sesuai takaran resep untuk memperoleh harga pokok produksi.
    public function hitungHPP(): float
    {
        $hpp = 0;
        foreach ($this->reseps as $resep) {
            $hpp += $resep->takaran * $resep->bahan->harga_per_satuan;
        }

        return $hpp;
    }

    // Menghitung selisih harga jual dengan HPP sebagai perkiraan margin menu.
    public function hitungMargin(): float
    {
        return $this->harga_jual - $this->hitungHPP();
    }
}
