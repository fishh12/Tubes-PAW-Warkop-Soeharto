<?php

namespace App\Http\Controllers\Dapur;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controller Publik Tanpa Login (Modul 3 — Nur Ayu Safitri)
 * Disinkronkan 100% dengan database/sql/warkop_soeharto_schema.sql (16 tabel):
 *  - Layar TV Antrean Indoor/Outdoor (baca view `v_layar_antrean_pelanggan`)
 *  - Halaman Status Pesanan di HP Pelanggan (Notifikasi + Getaran + Pengingat Self-Service)
 */
class AntreanPublikController extends Controller
{
    private function ambilDataLayarTv(int $cabangId): array
    {
        $rows = DB::table('v_layar_antrean_pelanggan')
            ->where('cabang_id', $cabangId)
            ->orderByDesc('waktu_panggil_terakhir')
            ->orderBy('waktu_mulai_proses', 'asc')
            ->get();

        return [
            'diproses' => $rows->where('status_tiket', 'diproses')->values()->all(),
            'siap'     => $rows->where('status_tiket', 'siap')->values()->all(),
        ];
    }

    /**
     * Halaman Layar TV Antrean (Indoor / Outdoor).
     */
    public function layarTv(int $cabangId = 1): View
    {
        $cabang = DB::table('cabang')->where('id', $cabangId)->first();

        return view('dapur.tv', [
            'cabang'   => $cabang,
            'cabangId' => $cabangId,
            'antrean'  => $this->ambilDataLayarTv($cabangId),
        ]);
    }

    /**
     * Endpoint JSON auto-refresh Layar TV setiap 3 detik.
     */
    public function apiLayarTv(int $cabangId = 1): JsonResponse
    {
        return response()->json([
            'updated_at' => now()->format('H:i:s'),
            'data'       => $this->ambilDataLayarTv($cabangId),
        ]);
    }

    private function ambilDetailStatus(string $noPesanan): ?array
    {
        $pesanan = DB::table('pesanan as p')
            ->join('cabang as c', 'c.id', '=', 'p.cabang_id')
            ->leftJoin('meja as m', 'm.id', '=', 'p.meja_id')
            ->where('p.no_pesanan', $noPesanan)
            ->select(
                'p.id',
                'p.no_pesanan',
                'p.no_antrean',
                'p.nama_pelanggan',
                'p.status',
                'p.asal_pesanan',
                'p.catatan',
                'p.waktu_pesan',
                'p.waktu_dibayar',
                'p.waktu_diambil',
                'c.nama_cabang',
                'm.nomor_meja',
                'm.area as area_meja'
            )
            ->first();

        if (! $pesanan) {
            return null;
        }

        $tiket = DB::table('tiket_dapur')
            ->where('pesanan_id', $pesanan->id)
            ->first();

        $panggilanTerakhir = null;
        if ($tiket) {
            $panggilanTerakhir = DB::table('panggilan_antrean')
                ->where('tiket_dapur_id', $tiket->id)
                ->orderByDesc('id')
                ->first();
        }

        $items = DB::table('detail_pesanan as dp')
            ->join('menu as mn', 'mn.id', '=', 'dp.menu_id')
            ->where('dp.pesanan_id', $pesanan->id)
            ->select('mn.nama_menu', 'dp.jumlah', 'dp.harga_satuan', 'dp.catatan_item')
            ->get();

        return [
            'pesanan'            => $pesanan,
            'tiket'              => $tiket,
            'panggilan_terakhir' => $panggilanTerakhir,
            'items'              => $items,
        ];
    }

    /**
     * Halaman Status Pesanan di HP Pelanggan (tanpa login).
     */
    public function statusPelanggan(string $noPesanan): View
    {
        $detail = $this->ambilDetailStatus($noPesanan);
        if (! $detail) {
            abort(404, 'Nomor pesanan tidak ditemukan. Silakan periksa kembali atau hubungi kasir.');
        }

        return view('dapur.status_pelanggan', $detail);
    }

    /**
     * Endpoint JSON untuk polling status HP pelanggan tiap 3 detik.
     */
    public function apiStatusPelanggan(string $noPesanan): JsonResponse
    {
        $detail = $this->ambilDetailStatus($noPesanan);
        if (! $detail) {
            return response()->json(['message' => 'Pesanan tidak ditemukan'], 404);
        }

        return response()->json([
            'status'         => $detail['pesanan']->status,
            'no_antrean'     => $detail['pesanan']->no_antrean,
            'nama_pelanggan' => $detail['pesanan']->nama_pelanggan,
            'panggilan_id'   => $detail['panggilan_terakhir']->id ?? null,
            'kanal'          => $detail['panggilan_terakhir']->kanal ?? null,
            'waktu_panggil'  => $detail['panggilan_terakhir']->waktu_panggil ?? null,
        ]);
    }
}
