<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bahan extends Model
{
    use HasFactory;

    // Model bahan menyimpan stok, satuan dasar, batas minimum, dan harga bahan.
    protected $table = 'bahans';

    protected $primaryKey = 'id_bahan';

    protected $fillable = [
        'kode_bahan',
        'nama_bahan',
        'satuan_dasar',
        'stok',
        'batas_minimum',
        'harga_per_satuan',
        'harga_diperbarui_pada',
    ];

    protected $casts = [
        'stok' => 'decimal:2',
        'batas_minimum' => 'decimal:2',
        'harga_per_satuan' => 'decimal:2',
        'harga_diperbarui_pada' => 'datetime',
    ];

    // Mengambil resep yang menggunakan bahan ini.
    public function reseps()
    {
        return $this->hasMany(
            Resep::class,
            'id_bahan',
            'id_bahan'
        );
    }

    // Mengambil riwayat pembelian atau penambahan stok bahan.
    public function stokMasuks(): HasMany
    {
        return $this->hasMany(StokMasuk::class, 'id_bahan', 'id_bahan');
    }

    // Mengambil catatan perubahan stok manual, seperti opname atau bahan rusak.
    public function penyesuaianStoks(): HasMany
    {
        return $this->hasMany(PenyesuaianStok::class, 'id_bahan', 'id_bahan');
    }
}
