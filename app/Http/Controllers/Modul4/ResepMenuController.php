<?php

namespace App\Http\Controllers\Modul4;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\KategoriMenu;
use App\Models\LogAktivitas;
use App\Models\Menu;
use App\Models\MenuBahanBaku;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResepMenuController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'kategori_id' => ['nullable', 'integer', 'exists:kategori_menu,id'],
            'status_resep' => ['nullable', 'in:sudah,belum'],
        ]);

        $user = Auth::user();
        $cabangFilterId = $user->role === 'dapur_barista' ? (int) $user->cabang_id : null;

        $menuQuery = Menu::with([
            'kategori',
            'resepBahan' => fn ($q) => $q->with('bahanBaku.cabang')->orderBy('id'),
        ])
            ->where('aktif', true)
            ->orderBy('kategori_id')
            ->orderBy('nama_menu');

        if (! empty($validated['cari'])) {
            $menuQuery->where('nama_menu', 'like', '%'.trim($validated['cari']).'%');
        }

        if (! empty($validated['kategori_id'])) {
            $menuQuery->where('kategori_id', (int) $validated['kategori_id']);
        }

        if (($validated['status_resep'] ?? '') === 'sudah') {
            $menuQuery->has('resepBahan');
        } elseif (($validated['status_resep'] ?? '') === 'belum') {
            $menuQuery->doesntHave('resepBahan');
        }

        $menus = $menuQuery->get();

        $bahanQuery = BahanBaku::with('cabang')
            ->where('aktif', true)
            ->orderBy('nama');

        if ($cabangFilterId) {
            $bahanQuery->where('cabang_id', $cabangFilterId);
        }

        $bahans = $bahanQuery->get();
        $kategoris = KategoriMenu::orderBy('urutan')->orderBy('nama_kategori')->get();

        $totalMenuAktif = Menu::where('aktif', true)->count();
        $totalMenuBeresep = Menu::where('aktif', true)->has('resepBahan')->count();

        return view('modul4.resep-menu.index', compact(
            'menus',
            'bahans',
            'kategoris',
            'totalMenuAktif',
            'totalMenuBeresep'
        ));
    }

    public function store(Request $request, Menu $menu)
    {
        $validated = $request->validate([
            'bahan_baku_id' => ['required', 'integer', 'exists:bahan_baku,id'],
            'jumlah_pakai' => ['required', 'numeric', 'gt:0', 'max:999999.999'],
        ]);

        $user = Auth::user();
        $bahan = BahanBaku::findOrFail($validated['bahan_baku_id']);

        if ($user->role === 'dapur_barista' && (int) $bahan->cabang_id !== (int) $user->cabang_id) {
            return back()->withErrors(['bahan_baku_id' => 'Bahan baku tidak termasuk dalam cabang Anda.']);
        }

        $resep = MenuBahanBaku::updateOrCreate(
            [
                'menu_id' => $menu->id,
                'bahan_baku_id' => $bahan->id,
            ],
            [
                'jumlah_pakai' => $validated['jumlah_pakai'],
            ]
        );

        LogAktivitas::create([
            'user_id' => $user->id,
            'aksi' => 'ATUR_RESEP_MENU',
            'nama_tabel' => 'menu_bahan_baku',
            'record_id' => $resep->id,
            'nilai_lama' => null,
            'nilai_baru' => $menu->nama_menu.' -> '.$bahan->nama.' ('.$validated['jumlah_pakai'].' '.$bahan->satuan.')',
            'waktu_aksi' => now(),
        ]);

        return back()->with('success', 'Komposisi '.$bahan->nama.' untuk '.$menu->nama_menu.' berhasil disimpan.');
    }

    public function destroy(Menu $menu, MenuBahanBaku $resep)
    {
        abort_if((int) $resep->menu_id !== (int) $menu->id, 404);

        $label = $menu->nama_menu.' -> '.($resep->bahanBaku->nama ?? 'Bahan #'.$resep->bahan_baku_id);
        $resepId = $resep->id;
        $resep->delete();

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aksi' => 'HAPUS_RESEP_MENU',
            'nama_tabel' => 'menu_bahan_baku',
            'record_id' => $resepId,
            'nilai_lama' => $label,
            'nilai_baru' => null,
            'waktu_aksi' => now(),
        ]);

        return back()->with('success', 'Bahan dihapus dari komposisi menu.');
    }
}