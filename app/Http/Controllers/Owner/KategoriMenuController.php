<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\KategoriMenu;
use App\Models\LogAktivitas;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class KategoriMenuController extends Controller
{
    public function index()
    {
        $daftarKategori = KategoriMenu::withCount('menu')->orderBy('urutan', 'asc')->get();

        return view('owner.kategori_menu.index', compact('daftarKategori'));
    }

    public function create()
    {
        return view('owner.kategori_menu.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:50', 'unique:kategori_menu,nama_kategori'],
            'urutan' => ['required', 'integer', 'min:1'],
        ]);

        $kategori = KategoriMenu::create($validated);

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aksi' => 'TAMBAH_KATEGORI_MENU',
            'nama_tabel' => 'kategori_menu',
            'record_id' => $kategori->id,
            'nilai_lama' => null,
            'nilai_baru' => json_encode($kategori->toArray()),
            'waktu_aksi' => now(),
        ]);

        return redirect()->route('owner.kategori-menu.index')->with('success', 'Kategori menu berhasil ditambahkan.');
    }

    public function edit(KategoriMenu $kategoriMenu)
    {
        return view('owner.kategori_menu.edit', compact('kategoriMenu'));
    }

    public function update(Request $request, KategoriMenu $kategoriMenu)
    {
        $validated = $request->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:50',
                Rule::unique('kategori_menu', 'nama_kategori')->ignore($kategoriMenu->id),
            ],
            'urutan' => ['required', 'integer', 'min:1'],
        ]);

        $nilaiLama = json_encode($kategoriMenu->toArray());
        $kategoriMenu->update($validated);

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aksi' => 'UBAH_KATEGORI_MENU',
            'nama_tabel' => 'kategori_menu',
            'record_id' => $kategoriMenu->id,
            'nilai_lama' => $nilaiLama,
            'nilai_baru' => json_encode($kategoriMenu->fresh()->toArray()),
            'waktu_aksi' => now(),
        ]);

        return redirect()->route('owner.kategori-menu.index')->with('success', 'Kategori menu berhasil diperbarui.');
    }

    public function destroy(KategoriMenu $kategoriMenu)
    {
        try {
            $nilaiLama = json_encode($kategoriMenu->toArray());
            $kategoriId = $kategoriMenu->id;
            $kategoriMenu->delete();

            LogAktivitas::create([
                'user_id' => Auth::id(),
                'aksi' => 'HAPUS_KATEGORI_MENU',
                'nama_tabel' => 'kategori_menu',
                'record_id' => $kategoriId,
                'nilai_lama' => $nilaiLama,
                'nilai_baru' => null,
                'waktu_aksi' => now(),
            ]);

            return redirect()->route('owner.kategori-menu.index')->with('success', 'Kategori menu berhasil dihapus.');
        } catch (QueryException $e) {
            return redirect()->route('owner.kategori-menu.index')->with('error', 'Kategori tidak dapat dihapus karena masih memiliki daftar menu terkait.');
        }
    }
}