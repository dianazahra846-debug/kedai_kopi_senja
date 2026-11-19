<?php

namespace App\Models;

use Database\Factories\PenyesuaianStokFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenyesuaianStok extends Model
{
    /** @use HasFactory<PenyesuaianStokFactory> */
    use HasFactory;

    protected $table = 'penyesuaian_stoks';

    protected $primaryKey = 'id_penyesuaian';

    protected $fillable = [
        'id_bahan',
        'id_user',
        'jenis',
        'perubahan',
        'alasan',
    ];

    protected $casts = [
        'perubahan' => 'decimal:2',
    ];

    public function bahan(): BelongsTo
    {
        return $this->belongsTo(Bahan::class, 'id_bahan', 'id_bahan');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
