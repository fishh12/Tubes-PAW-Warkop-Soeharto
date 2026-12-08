<?php

namespace App\Http\Controllers\Modul4;

use App\Http\Controllers\Controller;

class LaporanController extends Controller
{
    public function index()
    {
        return view('modul4.laporan.index');
    }
}
