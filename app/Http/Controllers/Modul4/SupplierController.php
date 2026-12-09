<?php

namespace App\Http\Controllers\Modul4;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'aktif' => ['nullable', 'in:1,0'],
        ]);

        $suppliers = Supplier::query()
            ->when($request->filled('cari'), fn ($query) => $query->where('nama', 'like', '%' . $request->string('cari')->toString() . '%')
                ->orWhere('kontak', 'like', '%' . $request->string('cari')->toString() . '%'))
            ->when($request->filled('aktif'), fn ($query) => $query->where('aktif', $request->string('aktif')->toString() === '1'))
            ->orderBy('nama')
            ->paginate(20)
            ->withQueryString();

        return view('modul4.supplier.index', compact('suppliers'));
    }

    public function create()
    {
        return view('modul4.supplier.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100', 'unique:supplier,nama'],
            'kontak' => ['nullable', 'string', 'max:50'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'aktif' => ['required', 'boolean'],
        ]);

        $supplier = Supplier::create($validated);

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aksi' => 'TAMBAH_SUPPLIER',
            'nama_tabel' => 'supplier',
            'record_id' => $supplier->id,
            'nilai_lama' => null,
            'nilai_baru' => $supplier->nama,
            'waktu_aksi' => now(),
        ]);

        return redirect()->route('stok.supplier.index')->with('success', 'Supplier berhasil ditambahkan.');
    }

    public function edit(int $supplier)
    {
        $supplierData = Supplier::findOrFail($supplier);

        return view('modul4.supplier.edit', ['supplierData' => $supplierData]);
    }

    public function update(Request $request, int $supplier)
    {
        $supplierData = Supplier::findOrFail($supplier);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('supplier', 'nama')->ignore($supplierData->id)],
            'kontak' => ['nullable', 'string', 'max:50'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'aktif' => ['required', 'boolean'],
        ]);

        $oldValue = $supplierData->nama;
        $supplierData->update($validated);

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aksi' => 'UBAH_SUPPLIER',
            'nama_tabel' => 'supplier',
            'record_id' => $supplierData->id,
            'nilai_lama' => $oldValue,
            'nilai_baru' => $supplierData->nama,
            'waktu_aksi' => now(),
        ]);

        return redirect()->route('stok.supplier.index')->with('success', 'Supplier berhasil diperbarui.');
    }
}
