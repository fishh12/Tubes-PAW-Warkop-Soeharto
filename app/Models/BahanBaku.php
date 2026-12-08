<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BahanBaku extends Model
{
    protected $table = 'bahan_baku';

    protected $fillable = [
        'cabang_id',
        'nama',
        'kategori',
        'satuan',
        'stok',
        'batas_minimum',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'stok' => 'decimal:2',
            'batas_minimum' => 'decimal:2',
            'aktif' => 'boolean',
        ];
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    public function mutasiStok()
    {
        return $this->hasMany(MutasiStok::class, 'bahan_baku_id');
    }
}