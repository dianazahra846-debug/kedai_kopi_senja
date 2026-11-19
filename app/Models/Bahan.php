<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bahan extends Model
{
    use HasFactory;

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

    public function reseps()
    {
        return $this->hasMany(
            Resep::class,
            'id_bahan',
            'id_bahan'
        );
    }

    public function stokMasuks(): HasMany
    {
        return $this->hasMany(StokMasuk::class, 'id_bahan', 'id_bahan');
    }

    public function penyesuaianStoks(): HasMany
    {
        return $this->hasMany(PenyesuaianStok::class, 'id_bahan', 'id_bahan');
    }
}
