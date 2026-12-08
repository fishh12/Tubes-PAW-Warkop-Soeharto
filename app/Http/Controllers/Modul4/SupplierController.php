<?php

namespace App\Http\Controllers\Modul4;

use App\Http\Controllers\Controller;

class SupplierController extends Controller
{
    public function index()
    {
        return view('modul4.supplier.index');
    }

    public function create()
    {
        return view('modul4.supplier.create');
    }

    public function edit(int $supplier)
    {
        return view('modul4.supplier.edit', ['supplierId' => $supplier]);
    }
}
