<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PanggilanAntrean extends Model
{
    protected $table = 'panggilan_antrean';

    const UPDATED_AT = null;

    protected $fillable = [
        'tiket_dapur_id',
        'dipanggil_oleh',
        'kanal',
        'waktu_panggil',
        'status_tampil',
    ];

    protected function casts(): array
    {
        return [
            'waktu_panggil' => 'datetime',
        ];
    }

    public function tiketDapur()
    {
        return $this->belongsTo(TiketDapur::class, 'tiket_dapur_id');
    }

    public function petugasPemanggil()
    {
        return $this->belongsTo(User::class, 'dipanggil_oleh');
    }
}