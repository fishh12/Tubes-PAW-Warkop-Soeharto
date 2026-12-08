<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TiketDapur extends Model
{
    protected $table = 'tiket_dapur';

    protected $fillable = [
        'pesanan_id',
        'ditangani_oleh',
        'status_tiket',
        'waktu_masuk',
        'waktu_mulai_proses',
        'waktu_siap',
        'waktu_diserahkan',
    ];

    protected function casts(): array
    {
        return [
            'waktu_masuk' => 'datetime',
            'waktu_mulai_proses' => 'datetime',
            'waktu_siap' => 'datetime',
            'waktu_diserahkan' => 'datetime',
        ];
    }

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'ditangani_oleh');
    }

    public function panggilanAntrean()
    {
        return $this->hasMany(PanggilanAntrean::class, 'tiket_dapur_id');
    }
}