<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokMasuk extends Model
{
    // Mencatat pembelian bahan yang menaikkan stok dan biaya persediaan.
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

    // Menghubungkan transaksi pembelian dengan bahan yang ditambahkan.
    public function bahan()
    {
        return $this->belongsTo(Bahan::class, 'id_bahan', 'id_bahan');
    }

    // Menunjukkan staf yang mencatat transaksi stok masuk.
    public function user() 
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');

    }
}
