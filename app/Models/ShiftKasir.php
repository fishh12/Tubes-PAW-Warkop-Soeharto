<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShiftKasir extends Model
{
    protected $table = 'shift_kasir';

    protected $fillable = [
        'cabang_id',
        'kasir_id',
        'waktu_buka',
        'waktu_tutup',
        'modal_awal',
        'total_tunai_sistem',
        'total_qris_sistem',
        'kas_tunai_fisik',
        'selisih_kas',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'waktu_buka' => 'datetime',
            'waktu_tutup' => 'datetime',
            'modal_awal' => 'decimal:2',
            'total_tunai_sistem' => 'decimal:2',
            'total_qris_sistem' => 'decimal:2',
            'kas_tunai_fisik' => 'decimal:2',
            'selisih_kas' => 'decimal:2',
        ];
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    public function kasir()
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'shift_id');
    }
}