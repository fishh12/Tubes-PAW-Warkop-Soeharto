<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'users';

    protected $fillable = [
        'cabang_id',
        'nama',
        'username',
        'password',
        'role',
        'aktif',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'aktif' => 'boolean',
        ];
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    public function pesananKasir()
    {
        return $this->hasMany(Pesanan::class, 'kasir_id');
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'kasir_id');
    }

    public function tiketDapur()
    {
        return $this->hasMany(TiketDapur::class, 'ditangani_oleh');
    }

    public function panggilanAntrean()
    {
        return $this->hasMany(PanggilanAntrean::class, 'dipanggil_oleh');
    }

    public function shiftKasir()
    {
        return $this->hasMany(ShiftKasir::class, 'kasir_id');
    }

    public function mutasiStok()
    {
        return $this->hasMany(MutasiStok::class, 'dicatat_oleh');
    }

    public function logAktivitas()
    {
        return $this->hasMany(LogAktivitas::class, 'user_id');
    }
}