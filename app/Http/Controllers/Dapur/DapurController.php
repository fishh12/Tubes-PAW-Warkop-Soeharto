<?php

namespace App\Http\Controllers\Dapur;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controller Dapur & Antrean (Modul 3 — Nur Ayu Safitri)
 * Disinkronkan 100% dengan database/sql/warkop_soeharto_schema.sql (16 tabel):
 *  - Tabel tulis : tiket_dapur, panggilan_antrean
 *  - View baca   : v_antrean_dapur
 *  - Tabel baca  : detail_pesanan, menu, kategori_menu
 *  - Trigger     : trg_tiket_dapur_after_update (otomatis sync pesanan.status & panggilan_antrean)
 */
class DapurController extends Controller
{
    private function cekAkses(bool $wajibUbah = false): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403, 'Silakan login terlebih dahulu.');
        }

        $boleh = $wajibUbah
            ? in_array($user->role, ['dapur_barista', 'owner'], true)
            : in_array($user->role, ['dapur_barista', 'kasir', 'owner'], true);

        if (! $boleh) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman Dapur / Barista.');
        }
    }

    /**
     * Ambil antrean aktif dari view `v_antrean_dapur` beserta rincian item menunya.
     */
    private function ambilDataAntrean(?int $cabangId): array
    {
        $query = DB::table('v_antrean_dapur')
            ->orderBy('waktu_masuk', 'asc');

        if ($cabangId !== null) {
            $query->where('cabang_id', $cabangId);
        }

        $tikets = $query->get();

        $tiketIds = $tikets->pluck('tiket_id')->all();
        $pesananIds = $tikets->pluck('pesanan_id')->all();

        $itemsByPesanan = DB::table('detail_pesanan as dp')
            ->join('menu as m', 'm.id', '=', 'dp.menu_id')
            ->join('kategori_menu as km', 'km.id', '=', 'm.kategori_id')
            ->whereIn('dp.pesanan_id', $pesananIds)
            ->select(
                'dp.pesanan_id',
                'm.nama_menu',
                'km.nama_kategori',
                'dp.jumlah',
                'dp.catatan_item'
            )
            ->get()
            ->groupBy('pesanan_id');

        $metodeByPesanan = DB::table('pembayaran')
            ->whereIn('pesanan_id', $pesananIds)
            ->where('status', 'terverifikasi')
            ->pluck('metode', 'pesanan_id');

        $jumlahPanggil = DB::table('panggilan_antrean')
            ->whereIn('tiket_dapur_id', $tiketIds)
            ->select(
                'tiket_dapur_id',
                DB::raw('COUNT(*) as total'),
                DB::raw('MAX(waktu_panggil) as terakhir')
            )
            ->groupBy('tiket_dapur_id')
            ->get()
            ->keyBy('tiket_dapur_id');

        $grouped = [
            'baru' => [],
            'diproses' => [],
            'siap' => [],
        ];

        foreach ($tikets as $t) {
            $infoPanggil = $jumlahPanggil[$t->tiket_id] ?? null;

            $card = [
                'tiket_id' => $t->tiket_id,
                'pesanan_id' => $t->pesanan_id,
                'no_pesanan' => $t->no_pesanan,
                'no_antrean' => $t->no_antrean,
                'nama_pelanggan' => $t->nama_pelanggan,
                'asal_pesanan' => $t->asal_pesanan,
                'nomor_meja' => $t->nomor_meja,
                'area_meja' => $t->area_meja,
                'catatan_pesanan' => $t->catatan_pesanan,
                'status_tiket' => $t->status_tiket,
                'nama_petugas_dapur' => $t->nama_petugas_dapur,
                'metode_bayar' => $metodeByPesanan[$t->pesanan_id] ?? null,
                'waktu_masuk' => $t->waktu_masuk,
                'waktu_mulai_proses' => $t->waktu_mulai_proses,
                'waktu_siap' => $t->waktu_siap,
                'jumlah_panggil' => $infoPanggil ? (int) $infoPanggil->total : 0,
                'panggil_terakhir' => $infoPanggil ? $infoPanggil->terakhir : null,
                'items' => ($itemsByPesanan[$t->pesanan_id] ?? collect())->values()->all(),
            ];

            if (isset($grouped[$t->status_tiket])) {
                $grouped[$t->status_tiket][] = $card;
            }
        }

        return $grouped;
    }

    /**
     * Halaman Layar Antrean Dapur / Barista.
     */
    public function index(Request $request): View
    {
        $this->cekAkses(false);

        $user = Auth::user();
        $cabangId = $user->cabang_id ?? ($request->integer('cabang_id') ?: null);

        return view('dapur.index', [
            'antrean' => $this->ambilDataAntrean($cabangId),
            'cabangId' => $cabangId,
            'bolehAksi' => in_array($user->role, ['dapur_barista', 'owner'], true),
        ]);
    }

    /**
     * Endpoint JSON untuk auto-refresh layar dapur setiap 3 detik.
     */
    public function apiAntrean(Request $request): JsonResponse
    {
        $this->cekAkses(false);

        $user = Auth::user();
        $cabangId = $user->cabang_id ?? ($request->integer('cabang_id') ?: null);

        return response()->json([
            'updated_at' => now()->format('H:i:s'),
            'data' => $this->ambilDataAntrean($cabangId),
        ]);
    }

    /**
     * Ubah status tiket 'baru' -> 'diproses'.
     * Memakai DB::raw('NOW()') agar selalu sinkron dengan jam MySQL & lolos CHECK chk_tiket_waktu.
     */
    public function mulaiProses(int $id): RedirectResponse
    {
        $this->cekAkses(true);

        $tiket = DB::table('tiket_dapur')->where('id', $id)->first();
        if (! $tiket) {
            abort(404, 'Tiket dapur tidak ditemukan.');
        }
        if ($tiket->status_tiket !== 'baru') {
            return back()->with('error', 'Hanya tiket berstatus BARU yang dapat mulai diproses.');
        }

        DB::table('tiket_dapur')
            ->where('id', $id)
            ->update([
                'status_tiket' => 'diproses',
                'ditangani_oleh' => Auth::id(),
                'waktu_mulai_proses' => DB::raw('GREATEST(NOW(), waktu_masuk)'),
                'updated_at' => DB::raw('NOW()'),
            ]);

        return back()->with('success', 'Pesanan ditandai sedang DIPROSES.');
    }

    /**
     * Ubah status tiket 'diproses' -> 'siap' dan langsung catat panggilan pertama di `panggilan_antrean`.
     */
    public function tandaiSiap(Request $request, int $id): RedirectResponse
    {
        $this->cekAkses(true);

        $validated = $request->validate([
            'kanal' => 'nullable|in:layar_dan_notifikasi,wireless_mic,keduanya',
        ]);

        $tiket = DB::table('tiket_dapur')->where('id', $id)->first();
        if (! $tiket) {
            abort(404, 'Tiket dapur tidak ditemukan.');
        }
        if ($tiket->status_tiket !== 'diproses') {
            return back()->with('error', 'Tiket harus berstatus DIPROSES sebelum ditandai SIAP.');
        }

        DB::transaction(function () use ($id, $tiket, $validated) {
            DB::table('tiket_dapur')
                ->where('id', $id)
                ->update([
                    'status_tiket' => 'siap',
                    'ditangani_oleh' => $tiket->ditangani_oleh ?? Auth::id(),
                    'waktu_siap' => DB::raw('GREATEST(NOW(), waktu_mulai_proses)'),
                    'updated_at' => DB::raw('NOW()'),
                ]);

            DB::table('panggilan_antrean')->insert([
                'tiket_dapur_id' => $id,
                'dipanggil_oleh' => Auth::id(),
                'kanal' => $validated['kanal'] ?? 'keduanya',
                'waktu_panggil' => DB::raw('NOW()'),
                'status_tampil' => 'aktif',
                'created_at' => DB::raw('NOW()'),
            ]);
        });

        $infoPesanan = DB::table('pesanan as p')
            ->leftJoin('meja as m', 'm.id', '=', 'p.meja_id')
            ->where('p.id', $tiket->pesanan_id)
            ->select('p.no_antrean', 'p.nama_pelanggan', 'm.nomor_meja')
            ->first();

        $targetLabel = $infoPesanan
            ? 'Pesanan '.$infoPesanan->no_antrean.' ('.($infoPesanan->nomor_meja ? 'Meja '.$infoPesanan->nomor_meja : 'Takeaway').', '.$infoPesanan->nama_pelanggan.') siap dan pelanggan sudah diberitahu.'
            : 'Pesanan SIAP di counter. Panggilan dikirim ke layar TV dan HP pelanggan.';

        return back()
            ->with('success', $targetLabel)
            ->with('notif_panggilan', $targetLabel);
    }

    /**
     * Panggil ulang pelanggan yang belum mengambil pesanan di counter.
     */
    public function panggilPelanggan(Request $request, int $id): RedirectResponse
    {
        $this->cekAkses(true);

        $validated = $request->validate([
            'kanal' => 'required|in:layar_dan_notifikasi,wireless_mic,keduanya',
        ]);

        $tiket = DB::table('tiket_dapur')->where('id', $id)->first();
        if (! $tiket) {
            abort(404, 'Tiket dapur tidak ditemukan.');
        }
        if ($tiket->status_tiket !== 'siap') {
            return back()->with('error', 'Hanya tiket berstatus SIAP yang dapat dipanggil.');
        }

        DB::table('panggilan_antrean')->insert([
            'tiket_dapur_id' => $id,
            'dipanggil_oleh' => Auth::id(),
            'kanal' => $validated['kanal'],
            'waktu_panggil' => DB::raw('NOW()'),
            'status_tampil' => 'aktif',
            'created_at' => DB::raw('NOW()'),
        ]);

        $infoPesanan = DB::table('pesanan as p')
            ->leftJoin('meja as m', 'm.id', '=', 'p.meja_id')
            ->where('p.id', $tiket->pesanan_id)
            ->select('p.no_antrean', 'p.nama_pelanggan', 'm.nomor_meja')
            ->first();

        $targetLabel = $infoPesanan
            ? 'Panggilan ulang dikirim untuk '.$infoPesanan->no_antrean.' ('.($infoPesanan->nomor_meja ? 'Meja '.$infoPesanan->nomor_meja : 'Takeaway').', '.$infoPesanan->nama_pelanggan.').'
            : 'Panggilan ulang berhasil dikirim.';

        return back()
            ->with('success', $targetLabel)
            ->with('notif_panggilan', $targetLabel);
    }

    /**
     * Ubah status tiket 'siap' -> 'diserahkan' setelah pelanggan mengambil sendiri di counter.
     * Trigger `trg_tiket_dapur_after_update` otomatis mengubah `pesanan.status = 'selesai'`,
     * mengisi `pesanan.waktu_diambil`, dan mengubah `panggilan_antrean.status_tampil = 'diambil'`.
     */
    public function tandaiDiserahkan(int $id): RedirectResponse
    {
        $this->cekAkses(true);

        $tiket = DB::table('tiket_dapur')->where('id', $id)->first();
        if (! $tiket) {
            abort(404, 'Tiket dapur tidak ditemukan.');
        }
        if ($tiket->status_tiket !== 'siap') {
            return back()->with('error', 'Hanya tiket berstatus SIAP yang dapat ditandai sudah diambil.');
        }

        DB::table('tiket_dapur')
            ->where('id', $id)
            ->update([
                'status_tiket' => 'diserahkan',
                'waktu_diserahkan' => DB::raw('GREATEST(NOW(), waktu_siap)'),
                'updated_at' => DB::raw('NOW()'),
            ]);

        return back()->with('success', 'Pesanan sudah diambil pelanggan (status pesanan otomatis SELESAI).');
    }
}
