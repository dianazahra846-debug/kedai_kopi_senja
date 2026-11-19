<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    protected $fillable = [
        'nama',
        'username',
        'no_hp',
        'password',
        'role',
        'wajib_ganti_password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'wajib_ganti_password' => 'boolean',
        'password' => 'hashed',
    ];

    // Relasi: User (Kasir/Pelanggan) membuat banyak Pesanan
    public function pesanans()
    {
        return $this->hasMany(Pesanan::class, 'id_user', 'id_user');
    }

    // Relasi: User (Manajer) mencatat banyak StokMasuk
    public function stokMasuks()
    {
        return $this->hasMany(StokMasuk::class, 'id_user', 'id_user');
    }

    public function penyesuaianStoks()
    {
        return $this->hasMany(PenyesuaianStok::class, 'id_user', 'id_user');
    }
}
