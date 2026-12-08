<?php

namespace App\Http\Controllers\Modul4;

use App\Http\Controllers\Controller;

class MutasiStokController extends Controller
{
    public function index()
    {
        return view('modul4.mutasi-stok.index');
    }

    public function create()
    {
        return view('modul4.mutasi-stok.create');
    }
}
