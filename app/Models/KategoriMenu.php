<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriMenu extends Model
{
    // Kategori mengelompokkan menu; kode kategori berupa teks dan bukan angka otomatis.
    protected $table = 'kategori_menus';

    protected $primaryKey = 'kode_kategori';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'kode_kategori',
        'nama_kategori',
    ];

    // Mengambil semua menu yang memakai kode kategori ini.
    public function menus(): HasMany
    {
        return $this->hasMany(Menu::class, 'kode_kategori', 'kode_kategori');
    }
}
