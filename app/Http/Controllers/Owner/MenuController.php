<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\KategoriMenu;
use App\Models\LogAktivitas;
use App\Models\Menu;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $query = Menu::with('kategori')
            ->orderBy('kategori_id', 'asc')
            ->orderBy('nama_menu', 'asc');

        if ($request->filled('cari')) {
            $query->where('nama_menu', 'like', '%'.trim($request->string('cari')).'%');
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->integer('kategori_id'));
        }

        $daftarMenu = $query->get();
        $daftarKategori = KategoriMenu::orderBy('urutan', 'asc')->get();

        return view('owner.menu.index', compact('daftarMenu', 'daftarKategori'));
    }

    public function create()
    {
        $daftarKategori = KategoriMenu::orderBy('urutan', 'asc')->get();

        return view('owner.menu.create', compact('daftarKategori'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kategori_id' => ['required', 'exists:kategori_menu,id'],
            'nama_menu' => ['required', 'string', 'max:100', 'unique:menu,nama_menu'],
            'deskripsi' => ['nullable', 'string'],
            'harga' => ['required', 'numeric', 'min:0'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'tersedia' => ['required', 'boolean'],
            'aktif' => ['required', 'boolean'],
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store('menu', 'public');
        }

        $menu = Menu::create([
            'kategori_id' => $validated['kategori_id'],
            'nama_menu' => $validated['nama_menu'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'harga' => $validated['harga'],
            'foto_path' => $fotoPath,
            'tersedia' => $validated['tersedia'],
            'aktif' => $validated['aktif'],
        ]);

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aksi' => 'TAMBAH_MENU',
            'nama_tabel' => 'menu',
            'record_id' => $menu->id,
            'nilai_lama' => null,
            'nilai_baru' => json_encode($menu->toArray()),
            'waktu_aksi' => now(),
        ]);

        return redirect()->route('owner.menu.index')->with('success', 'Menu baru berhasil ditambahkan.');
    }

    public function edit(Menu $menu)
    {
        $daftarKategori = KategoriMenu::orderBy('urutan', 'asc')->get();

        return view('owner.menu.edit', compact('menu', 'daftarKategori'));
    }

    public function update(Request $request, Menu $menu)
    {
        $validated = $request->validate([
            'kategori_id' => ['required', 'exists:kategori_menu,id'],
            'nama_menu' => [
                'required',
                'string',
                'max:100',
                Rule::unique('menu', 'nama_menu')->ignore($menu->id),
            ],
            'deskripsi' => ['nullable', 'string'],
            'harga' => ['required', 'numeric', 'min:0'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'tersedia' => ['required', 'boolean'],
            'aktif' => ['required', 'boolean'],
        ]);

        $nilaiLama = json_encode($menu->toArray());
        $fotoPath = $menu->foto_path;

        if ($request->hasFile('foto')) {
            if ($fotoPath && Storage::disk('public')->exists($fotoPath)) {
                Storage::disk('public')->delete($fotoPath);
            }
            $fotoPath = $request->file('foto')->store('menu', 'public');
        }

        $menu->update([
            'kategori_id' => $validated['kategori_id'],
            'nama_menu' => $validated['nama_menu'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'harga' => $validated['harga'],
            'foto_path' => $fotoPath,
            'tersedia' => $validated['tersedia'],
            'aktif' => $validated['aktif'],
        ]);

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aksi' => 'UBAH_MENU',
            'nama_tabel' => 'menu',
            'record_id' => $menu->id,
            'nilai_lama' => $nilaiLama,
            'nilai_baru' => json_encode($menu->fresh()->toArray()),
            'waktu_aksi' => now(),
        ]);

        return redirect()->route('owner.menu.index')->with('success', 'Data menu berhasil diperbarui.');
    }

    public function toggleTersedia(Menu $menu)
    {
        $nilaiLama = json_encode($menu->toArray());
        $menu->update([
            'tersedia' => ! $menu->tersedia,
        ]);

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aksi' => $menu->tersedia ? 'TANDAI_MENU_TERSEDIA' : 'TANDAI_MENU_HABIS',
            'nama_tabel' => 'menu',
            'record_id' => $menu->id,
            'nilai_lama' => $nilaiLama,
            'nilai_baru' => json_encode($menu->fresh()->toArray()),
            'waktu_aksi' => now(),
        ]);

        return redirect()
            ->route('owner.menu.index')
            ->with('success', $menu->nama_menu.' ditandai '.($menu->tersedia ? 'Tersedia.' : 'Habis.'));
    }

    public function destroy(Menu $menu)
    {
        try {
            $nilaiLama = json_encode($menu->toArray());
            $menuId = $menu->id;
            $fotoPath = $menu->foto_path;

            $menu->delete();

            if ($fotoPath && Storage::disk('public')->exists($fotoPath)) {
                Storage::disk('public')->delete($fotoPath);
            }

            LogAktivitas::create([
                'user_id' => Auth::id(),
                'aksi' => 'HAPUS_MENU',
                'nama_tabel' => 'menu',
                'record_id' => $menuId,
                'nilai_lama' => $nilaiLama,
                'nilai_baru' => null,
                'waktu_aksi' => now(),
            ]);

            return redirect()->route('owner.menu.index')->with('success', 'Menu berhasil dihapus.');
        } catch (QueryException $e) {
            return redirect()->route('owner.menu.index')->with('error', 'Menu tidak dapat dihapus karena sudah tercatat pada riwayat transaksi pesanan.');
        }
    }
}
