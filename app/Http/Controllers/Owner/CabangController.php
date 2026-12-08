<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Cabang;
use App\Models\LogAktivitas;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CabangController extends Controller
{
    public function index()
    {
        $daftarCabang = Cabang::orderBy('id', 'asc')->get();

        return view('owner.cabang.index', compact('daftarCabang'));
    }

    public function create()
    {
        return view('owner.cabang.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_cabang' => ['required', 'string', 'max:20', 'unique:cabang,kode_cabang'],
            'nama_cabang' => ['required', 'string', 'max:100'],
            'alamat' => ['required', 'string'],
            'aktif' => ['required', 'boolean'],
        ]);

        $cabang = Cabang::create($validated);

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aksi' => 'TAMBAH_CABANG',
            'nama_tabel' => 'cabang',
            'record_id' => $cabang->id,
            'nilai_lama' => null,
            'nilai_baru' => json_encode($cabang->toArray()),
            'waktu_aksi' => now(),
        ]);

        return redirect()->route('owner.cabang.index')->with('success', 'Cabang baru berhasil ditambahkan.');
    }

    public function edit(Cabang $cabang)
    {
        return view('owner.cabang.edit', compact('cabang'));
    }

    public function update(Request $request, Cabang $cabang)
    {
        $validated = $request->validate([
            'kode_cabang' => [
                'required',
                'string',
                'max:20',
                Rule::unique('cabang', 'kode_cabang')->ignore($cabang->id),
            ],
            'nama_cabang' => ['required', 'string', 'max:100'],
            'alamat' => ['required', 'string'],
            'aktif' => ['required', 'boolean'],
        ]);

        $nilaiLama = json_encode($cabang->toArray());
        $cabang->update($validated);

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aksi' => 'UBAH_CABANG',
            'nama_tabel' => 'cabang',
            'record_id' => $cabang->id,
            'nilai_lama' => $nilaiLama,
            'nilai_baru' => json_encode($cabang->fresh()->toArray()),
            'waktu_aksi' => now(),
        ]);

        return redirect()->route('owner.cabang.index')->with('success', 'Data cabang berhasil diperbarui.');
    }

    public function destroy(Cabang $cabang)
    {
        try {
            $nilaiLama = json_encode($cabang->toArray());
            $cabangId = $cabang->id;
            $cabang->delete();

            LogAktivitas::create([
                'user_id' => Auth::id(),
                'aksi' => 'HAPUS_CABANG',
                'nama_tabel' => 'cabang',
                'record_id' => $cabangId,
                'nilai_lama' => $nilaiLama,
                'nilai_baru' => null,
                'waktu_aksi' => now(),
            ]);

            return redirect()->route('owner.cabang.index')->with('success', 'Cabang berhasil dihapus.');
        } catch (QueryException $e) {
            return redirect()->route('owner.cabang.index')->with('error', 'Cabang tidak dapat dihapus karena masih memiliki data staf, meja, pesanan, atau stok terkait.');
        }
    }
}