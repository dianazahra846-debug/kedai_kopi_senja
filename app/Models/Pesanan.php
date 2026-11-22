<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    // Model pesanan menghubungkan pelanggan/kasir dengan item dan nilai transaksi.
    protected $table = 'pesanans';

    protected $primaryKey = 'id_pesanan';

    protected $fillable = [
        'id_user',
        'no_meja',
        'metode_bayar',
        'status',
        'subtotal',
        'diskon',
        'service',
        'pajak',
        'total',
    ];

    // Mengambil akun yang membuat pesanan.
    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    // Mengambil semua item menu yang tercatat pada pesanan.
    public function detailPesanans()
    {
        return $this->hasMany(DetailPesanan::class, 'id_pesanan', 'id_pesanan');
    }

    // Membentuk kode tampilan 4 digit; ID asli di database tetap tidak berubah.
    public function getKodePesananAttribute(): string
    {
        return '#'.str_pad($this->id_pesanan, 4, '0', STR_PAD_LEFT);
    }
}
