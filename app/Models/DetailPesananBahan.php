<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPesananBahan extends Model
{
    protected $table = 'detail_pesanan_bahans';
    protected $primaryKey = 'id_detail_bahan';

    protected $fillable = [
        'id_detail',
        'id_bahan',
        'nama_bahan',
        'satuan_dasar',
        'jumlah_dipakai',
    ];

    protected $casts = [
        'jumlah_dipakai' => 'decimal:2',
    ];

    public function detailPesanan()
    {
        return $this->belongsTo(DetailPesanan::class, 'id_detail', 'id_detail');
    }
}
