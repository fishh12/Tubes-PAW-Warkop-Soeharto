<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MutasiStok extends Model
{
    protected $table = 'mutasi_stok';

    const UPDATED_AT = null;

    protected $fillable = [
        'bahan_baku_id',
        'supplier_id',
        'dicatat_oleh',
        'jenis',
        'jumlah',
        'harga_beli',
        'keterangan',
        'waktu_mutasi',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'harga_beli' => 'decimal:2',
            'waktu_mutasi' => 'datetime',
        ];
    }

    public function bahanBaku()
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function pencatat()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}