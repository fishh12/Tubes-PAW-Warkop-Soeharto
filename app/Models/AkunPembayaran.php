<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AkunPembayaran extends Model
{
    protected $table = 'akun_pembayaran';

    protected $fillable = [
        'cabang_id',
        'metode',
        'nama_merchant',
        'gambar_qris',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'akun_pembayaran_id');
    }
}