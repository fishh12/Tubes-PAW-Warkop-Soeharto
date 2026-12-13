<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Meja extends Model
{
    protected $table = 'meja';

protected $fillable = [
        'cabang_id',
        'nomor_meja',
        'area',
        'kapasitas',
        'kode_qr',
        'aktif',
        'posisi_baris',
        'posisi_kolom',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'posisi_baris' => 'integer',
            'posisi_kolom' => 'integer',
        ];
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    public function pesanan()
    {
        return $this->hasMany(Pesanan::class, 'meja_id');
    }
}