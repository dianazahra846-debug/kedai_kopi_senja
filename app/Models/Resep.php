<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Resep extends Model
{
    // Satu baris resep menghubungkan sebuah menu dengan bahan dan jumlah takarannya.
    protected $table = 'reseps';

    protected $primaryKey = 'id_resep';

    protected $fillable = [
        'id_menu',
        'id_bahan',
        'takaran',
    ];

    // Menunjuk menu yang dibuat menggunakan takaran resep ini.
    public function menu()
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }

    // Menunjuk bahan yang harus disiapkan untuk resep ini.
    public function bahan()
    {
        return $this->belongsTo(Bahan::class, 'id_bahan', 'id_bahan');
    }

    // Mengalikan takaran per porsi dengan jumlah porsi yang dipesan.
    public function hitungKebutuhan(int $porsi): float
    {
        return $this->takaran * $porsi;
    }
}
