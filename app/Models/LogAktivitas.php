<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'aksi',
        'nama_tabel',
        'record_id',
        'nilai_lama',
        'nilai_baru',
        'waktu_aksi',
    ];

    protected function casts(): array
    {
        return [
            'waktu_aksi' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}