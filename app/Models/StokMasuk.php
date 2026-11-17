<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokMasuk extends Model
{
    protected $table = 'stok_masuks';
    protected $primaryKey = 'id_stok_masuk';
    
    protected $fillable = [
        'id_bahan',
        'id_user',
        'tanggal',
        'jumlah',
        'harga_satuan_beli',
        'total_pengeluaran',
        'catatan',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'harga_satuan_beli' => 'decimal:2',
        'total_pengeluaran' => 'decimal:2',
    ];

    public function bahan()
    {
        return $this->belongsTo(Bahan::class, 'id_bahan', 'id_bahan');
    }
    
    public function user() 
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
        
    }

}
