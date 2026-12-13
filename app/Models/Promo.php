<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Promo extends Model
{
    protected $table = 'promo';

    protected $fillable = [
        'nama_promo',
        'kode_promo',
        'jenis_promo',
        'tipe_diskon',
        'nilai_diskon',
        'minimal_belanja',
        'maksimal_diskon',
        'jam_mulai',
        'jam_selesai',
        'tanggal_mulai',
        'tanggal_selesai',
        'wajib_verifikasi_kasir',
        'aktif',
        'keterangan',
    ];

    protected $casts = [
        'nilai_diskon' => 'float',
        'minimal_belanja' => 'float',
        'maksimal_diskon' => 'float',
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'wajib_verifikasi_kasir' => 'boolean',
        'aktif' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Promo $promo) {
            if (empty($promo->kode_promo)) {
                $prefix = Str::upper(Str::substr(Str::slug($promo->nama_promo ?? 'PROMO', ''), 0, 8));
                $prefix = $prefix !== '' ? $prefix : 'PROMO';

                do {
                    $kode = $prefix . '-' . Str::upper(Str::random(4));
                } while (self::where('kode_promo', $kode)->exists());

                $promo->kode_promo = $kode;
            } else {
                $promo->kode_promo = Str::upper(trim($promo->kode_promo));
            }
        });
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'promo_id');
    }

    public function isBerlakuSaat(Carbon $waktu): bool
    {
        if (!$this->aktif) {
            return false;
        }

        if ($this->jenis_promo === 'pelajar') {
            if (!$this->jam_mulai || !$this->jam_selesai) {
                return false;
            }
            $jamSekarang = $waktu->format('H:i:s');
            return $jamSekarang >= $this->jam_mulai && $jamSekarang <= $this->jam_selesai;
        }

        if ($this->jenis_promo === 'season') {
            if (!$this->tanggal_mulai || !$this->tanggal_selesai) {
                return false;
            }
            $hariIni = $waktu->copy()->startOfDay();
            return $hariIni->betweenIncluded(
                $this->tanggal_mulai->copy()->startOfDay(),
                $this->tanggal_selesai->copy()->startOfDay()
            );
        }

        // Promo umum: tetap hormati batas tanggal/jam jika diisi opsional
        if ($this->tanggal_mulai && $waktu->copy()->startOfDay()->lt($this->tanggal_mulai->copy()->startOfDay())) {
            return false;
        }
        if ($this->tanggal_selesai && $waktu->copy()->startOfDay()->gt($this->tanggal_selesai->copy()->startOfDay())) {
            return false;
        }
        if ($this->jam_mulai && $this->jam_selesai) {
            $jamSekarang = $waktu->format('H:i:s');
            return $jamSekarang >= $this->jam_mulai && $jamSekarang <= $this->jam_selesai;
        }

        return true;
    }

    public function hitungDiskon(float $subtotal): float
    {
        if ($subtotal <= 0 || $subtotal < (float) $this->minimal_belanja) {
            return 0.0;
        }

        if ($this->tipe_diskon === 'persen') {
            $diskon = $subtotal * ((float) $this->nilai_diskon / 100);
            if ($this->maksimal_diskon !== null && (float) $this->maksimal_diskon > 0) {
                $diskon = min($diskon, (float) $this->maksimal_diskon);
            }
        } else {
            $diskon = (float) $this->nilai_diskon;
        }

        return round(min($subtotal, max(0.0, $diskon)), 2);
    }
}