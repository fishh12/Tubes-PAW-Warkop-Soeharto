<?php

namespace App\Http\Controllers\Modul4;

use App\Http\Controllers\Controller;

class ShiftKasirController extends Controller
{
    public function index()
    {
        return view('modul4.shift.index');
    }

    public function create()
    {
        return view('modul4.shift.create');
    }

    public function show(int $shift)
    {
        return view('modul4.shift.show', ['shiftId' => $shift]);
    }
}
