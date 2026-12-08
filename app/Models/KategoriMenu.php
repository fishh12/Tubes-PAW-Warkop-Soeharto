<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KategoriMenu extends Model
{
    protected $table = 'kategori_menu';

    public $timestamps = false;

    protected $fillable = [
        'nama_kategori',
        'urutan',
    ];

    public function menu()
    {
        return $this->hasMany(Menu::class, 'kategori_id');
    }
}