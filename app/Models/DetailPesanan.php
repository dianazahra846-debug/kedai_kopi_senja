<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPesanan extends Model
{
    // Model ini menyimpan satu baris menu dalam pesanan, termasuk harga saat transaksi dibuat.
    protected $table = 'detail_pesanans';

    protected $primaryKey = 'id_detail';

    protected $fillable = [
        'id_pesanan',
        'id_menu',
        'jumlah',
        'ukuran',
        'harga_satuan',
        'subtotal_item',
        'diskon_item',
    ];

    // Menghubungkan baris detail ke pesanan induknya.
    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    // Menghubungkan detail dengan menu agar nama dan data menu dapat ditampilkan.
    public function menu()
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }

    // Mengambil snapshot bahan yang dipakai untuk membuat item ini.
    public function bahanTerpakai()
    {
        return $this->hasMany(DetailPesananBahan::class, 'id_detail', 'id_detail');
    }
}
