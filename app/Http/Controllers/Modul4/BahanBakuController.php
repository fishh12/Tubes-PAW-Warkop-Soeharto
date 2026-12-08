<?php

namespace App\Http\Controllers\Modul4;

use App\Http\Controllers\Controller;

class BahanBakuController extends Controller
{
    public function index()
    {
        return view('modul4.bahan-baku.index');
    }

    public function create()
    {
        return view('modul4.bahan-baku.create');
    }

    public function edit(int $bahan_baku)
    {
        return view('modul4.bahan-baku.edit', ['bahanBakuId' => $bahan_baku]);
    }
}
