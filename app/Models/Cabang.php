<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cabang extends Model
{
    protected $table = 'cabang';

    protected $fillable = [
        'kode_cabang',
        'nama_cabang',
        'alamat',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function users()
    {
        return $this->hasMany(User::class, 'cabang_id');
    }

    public function meja()
    {
        return $this->hasMany(Meja::class, 'cabang_id');
    }

    public function pesanan()
    {
        return $this->hasMany(Pesanan::class, 'cabang_id');
    }

    public function akunPembayaran()
    {
        return $this->hasMany(AkunPembayaran::class, 'cabang_id');
    }

    public function shiftKasir()
    {
        return $this->hasMany(ShiftKasir::class, 'cabang_id');
    }

    public function bahanBaku()
    {
        return $this->hasMany(BahanBaku::class, 'cabang_id');
    }
}