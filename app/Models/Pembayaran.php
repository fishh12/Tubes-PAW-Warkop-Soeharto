<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $fillable = [
        'pesanan_id',
        'shift_id',
        'kasir_id',
        'akun_pembayaran_id',
        'metode',
        'nominal_tagihan',
        'nominal_bayar',
        'kembalian',
        'no_referensi',
        'status',
        'waktu_bayar',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'nominal_tagihan' => 'decimal:2',
            'nominal_bayar' => 'decimal:2',
            'kembalian' => 'decimal:2',
            'waktu_bayar' => 'datetime',
        ];
    }

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    public function shiftKasir()
    {
        return $this->belongsTo(ShiftKasir::class, 'shift_id');
    }

    public function kasir()
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function akunPembayaran()
    {
        return $this->belongsTo(AkunPembayaran::class, 'akun_pembayaran_id');
    }
}