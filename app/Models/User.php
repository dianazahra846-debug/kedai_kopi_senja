<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use Notifiable;

    // Akun dipakai untuk autentikasi dan dibedakan berdasarkan peran pengguna.
    protected $table = 'users';

    protected $primaryKey = 'id_user';

    protected $fillable = [
        'nama',
        'username',
        'no_hp',
        'email',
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
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    // Mengambil pesanan yang dibuat oleh akun ini.
    public function pesanans()
    {
        return $this->hasMany(Pesanan::class, 'id_user', 'id_user');
    }

    // Mengambil transaksi stok masuk yang dicatat akun ini.
    public function stokMasuks()
    {
        return $this->hasMany(StokMasuk::class, 'id_user', 'id_user');
    }

    // Mengambil catatan penyesuaian stok yang dibuat akun ini.
    public function penyesuaianStoks()
    {
        return $this->hasMany(PenyesuaianStok::class, 'id_user', 'id_user');
    }
}
