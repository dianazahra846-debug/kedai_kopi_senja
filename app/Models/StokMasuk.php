<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokMasuk extends Model
{
    protected $table = 'stok_masuk';
    protected $primaryKey = 'id_stok_masuk';
    
    protected $fillable = [
        'id_bahan',
        'id_user',
        'tanggal',
        'jumlah',
    ];

    protected $casts = [
        'tanggal' => 'date',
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
