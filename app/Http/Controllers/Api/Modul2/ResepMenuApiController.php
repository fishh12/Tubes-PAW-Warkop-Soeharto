<?php

namespace App\Http\Controllers\Api\Modul2;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\LogAktivitas;
use App\Models\Menu;
use App\Models\MenuBahanBaku;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ResepMenuApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cari' => ['nullable', 'string', 'max:100'],
            'kategori_id' => ['nullable', 'integer', 'exists:kategori_menu,id'],
            'status_resep' => ['nullable', 'in:sudah,belum'],
        ]);

        if ($validator->fails()) {
            return $this->fail('Parameter filter tidak valid.', 422, $validator->errors());
        }

        $validated = $validator->validated();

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

        $menus = $menuQuery->get()->map(function (Menu $menu) {
            $estimasiPorsi = null;
            if ($menu->resepBahan->isNotEmpty()) {
                $estimasiPorsi = $menu->resepBahan->map(function ($item) {
                    $stok = (float) ($item->bahanBaku->stok ?? 0);
                    $pakai = (float) $item->jumlah_pakai;

                    return $pakai > 0 ? (int) floor($stok / $pakai) : 0;
                })->min();
            }

            return [
                'id' => $menu->id,
                'nama_menu' => $menu->nama_menu,
                'harga' => (float) $menu->harga,
                'tersedia' => (bool) $menu->tersedia,
                'kategori' => $menu->kategori ? [
                    'id' => $menu->kategori->id,
                    'nama_kategori' => $menu->kategori->nama_kategori,
                ] : null,
                'estimasi_porsi' => $estimasiPorsi,
                'komposisi_bahan' => $menu->resepBahan->map(function (MenuBahanBaku $item) {
                    $bahan = $item->bahanBaku;
                    $stokNow = (float) ($bahan->stok ?? 0);
                    $pakai = (float) $item->jumlah_pakai;

                    return [
                        'resep_id' => $item->id,
                        'bahan_baku_id' => $item->bahan_baku_id,
                        'nama_bahan' => $bahan->nama ?? '-',
                        'satuan' => $bahan->satuan ?? '',
                        'cabang' => $bahan?->cabang?->nama_cabang ?? '-',
                        'jumlah_pakai' => $pakai,
                        'stok_saat_ini' => $stokNow,
                        'kapasitas_porsi' => $pakai > 0 ? (int) floor($stokNow / $pakai) : 0,
                    ];
                })->values(),
            ];
        });

        $totalMenuAktif = Menu::where('aktif', true)->count();
        $totalMenuBeresep = Menu::where('aktif', true)->has('resepBahan')->count();

        return $this->ok([
            'ringkasan' => [
                'total_menu_aktif' => $totalMenuAktif,
                'sudah_beresep' => $totalMenuBeresep,
                'belum_beresep' => max(0, $totalMenuAktif - $totalMenuBeresep),
            ],
            'menus' => $menus,
        ], 'Daftar resep dan komposisi menu berhasil diambil.');
    }

    public function store(Request $request, Menu $menu)
    {
        $validator = Validator::make($request->all(), [
            'bahan_baku_id' => ['required', 'integer', 'exists:bahan_baku,id'],
            'jumlah_pakai' => ['required', 'numeric', 'gt:0', 'max:999999.999'],
        ]);

        if ($validator->fails()) {
            return $this->fail('Validasi komposisi resep gagal.', 422, $validator->errors());
        }

        $validated = $validator->validated();
        $user = $request->user();
        $bahan = BahanBaku::findOrFail($validated['bahan_baku_id']);

        if ($user->role === 'dapur_barista' && (int) $bahan->cabang_id !== (int) $user->cabang_id) {
            return $this->fail('Bahan baku tidak termasuk dalam cabang Anda.', 403);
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

        $resep->load('bahanBaku.cabang');

        return $this->ok(
            $resep,
            'Komposisi '.$bahan->nama.' untuk '.$menu->nama_menu.' berhasil disimpan.',
            201
        );
    }

    public function destroy(Request $request, Menu $menu, MenuBahanBaku $resep)
    {
        if ((int) $resep->menu_id !== (int) $menu->id) {
            return $this->fail('Data komposisi bahan tidak ditemukan pada menu ini.', 404);
        }

        $label = $menu->nama_menu.' -> '.($resep->bahanBaku->nama ?? 'Bahan #'.$resep->bahan_baku_id);
        $resepId = $resep->id;
        $resep->delete();

        LogAktivitas::create([
            'user_id' => $request->user()->id,
            'aksi' => 'HAPUS_RESEP_MENU',
            'nama_tabel' => 'menu_bahan_baku',
            'record_id' => $resepId,
            'nilai_lama' => $label,
            'nilai_baru' => null,
            'waktu_aksi' => now(),
        ]);

        return $this->ok(null, 'Bahan berhasil dihapus dari komposisi menu.');
    }
}