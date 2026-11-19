<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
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

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function detailPesanans()
    {
        return $this->hasMany(DetailPesanan::class, 'id_pesanan', 'id_pesanan');
    }

    // Format nomor pesanan 4 digit seperti pada wireframe (#0127)
    public function getKodePesananAttribute(): string
    {
        return '#'.str_pad($this->id_pesanan, 4, '0', STR_PAD_LEFT);
    }
}
