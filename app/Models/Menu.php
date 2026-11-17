<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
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

    public function reseps()
    {
        return $this->hasMany(Resep::class, 'id_menu', 'id_menu');
    }

    public function kategoriMenu()
    {
        return $this->belongsTo(KategoriMenu::class, 'kode_kategori', 'kode_kategori');
    }

    public function detailPesanans()
    {
        return $this->hasMany(DetailPesanan::class, 'id_menu', 'id_menu');
    }

    // Method sesuai Class Diagram: cek apakah menu bisa dipesan (aktif, punya resep, stok cukup 1 porsi)
    public function cekKetersediaan(): array
    {
        if (! $this->is_aktif) {
            return ['tersedia' => false, 'status_label' => 'Nonaktif'];
        }

        if ($this->reseps->isEmpty()) {
            return ['tersedia' => false, 'status_label' => 'Belum ada resep'];
        }

        foreach ($this->reseps as $resep) {
            if ($resep->bahan->stok < $resep->takaran) {
                return ['tersedia' => false, 'status_label' => 'Habis'];
            }
        }

        return ['tersedia' => true, 'status_label' => 'Tersedia'];
    }

    // Method sesuai Class Diagram: hitung HPP dari resep
    public function hitungHPP(): float
    {
        $hpp = 0;
        foreach ($this->reseps as $resep) {
            $hpp += $resep->takaran * $resep->bahan->harga_per_satuan;
        }

        return $hpp;
    }

    // Method sesuai Class Diagram: hitung Margin = Harga Jual - HPP
    public function hitungMargin(): float
    {
        return $this->harga_jual - $this->hitungHPP();
    }
}
