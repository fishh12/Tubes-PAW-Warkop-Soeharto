<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    protected $table = 'pesanan';

 protected $fillable = [
        'no_pesanan',
        'no_antrean',
        'cabang_id',
        'meja_id',
        'kasir_id',
        'asal_pesanan',
        'nama_pelanggan',
        'status',
        'catatan',
        'waktu_pesan',
        'waktu_dibayar',
        'waktu_diambil',
        'promo_id',
        'diskon_nominal',
    ];

    protected function casts(): array
    {
        return [
            'waktu_pesan' => 'datetime',
            'waktu_dibayar' => 'datetime',
            'waktu_diambil' => 'datetime',
            'diskon_nominal' => 'float',
        ];
    }

    public function promo()
    {
        return $this->belongsTo(Promo::class, 'promo_id');
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    public function meja()
    {
        return $this->belongsTo(Meja::class, 'meja_id');
    }

    public function kasir()
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function detailPesanan()
    {
        return $this->hasMany(DetailPesanan::class, 'pesanan_id');
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'pesanan_id');
    }

    public function tiketDapur()
    {
        return $this->hasOne(TiketDapur::class, 'pesanan_id');
    }

}